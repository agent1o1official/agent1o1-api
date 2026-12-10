<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the tables owned by the inference package: the model catalog, the
 * backends that serve each model and what they cost, and the AI provider keys
 * and settings that decide where a call runs.
 *
 * Published into the app by `php artisan inference:install`.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->createModelCatalogTable();
        $this->createModelRoutesTable();
        $this->createAiProviderCredentialsTable();
        $this->createWorkspaceAiKeyPoliciesTable();
        $this->createWorkspaceModelSettingsTable();
        $this->createModelPricesTable();
        $this->createAiEndpointsTable();
        $this->createAiProviderPausesTable();
        $this->createModelPriceVersionsTable();
        $this->createAiProviderSettingsTable();
        $this->createWorkspaceModelPreferencesTable();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workspace_model_preferences');
        Schema::dropIfExists('ai_provider_settings');
        Schema::dropIfExists('model_price_versions');
        Schema::dropIfExists('ai_provider_pauses');
        Schema::dropIfExists('ai_endpoints');
        Schema::dropIfExists('model_prices');
        Schema::dropIfExists('workspace_model_settings');
        Schema::dropIfExists('workspace_ai_key_policies');
        Schema::dropIfExists('ai_provider_credentials');
        Schema::dropIfExists('model_routes');
        Schema::dropIfExists('model_catalog');
    }

    /**
     * Create the `model_catalog` table: the models members can choose from.
     *
     * An entry is the model a member picks, not the backend that runs it: one or
     * more `model_routes` serve it. A model being retired names its successor in
     * `replacement_slug`.
     */
    private function createModelCatalogTable(): void
    {
        Schema::create('model_catalog', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('display_name');
            $table->string('brand');
            $table->json('capabilities')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_internal')->default(false);
            $table->string('description', 500)->nullable();
            $table->json('strengths')->nullable();
            $table->string('speed')->nullable();
            $table->unsignedTinyInteger('cost_tier')->nullable();
            $table->timestamp('retires_at')->nullable();
            $table->string('replacement_slug')->nullable();
            // The cheapest plan that may use the model; null allows every plan.
            $table->foreignUuid('min_plan_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Create the `model_routes` table: the backends that serve a catalog model.
     *
     * A model can have several routes. A call tries them in `priority` order and
     * fails over to the next one on a transient error.
     */
    private function createModelRoutesTable(): void
    {
        Schema::create('model_routes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('model_catalog_id')->constrained('model_catalog')->cascadeOnDelete();
            // A `laravel/ai` provider: a built-in one or a key from `config/ai.php`.
            $table->string('execution_provider');
            $table->string('execution_model_id');
            $table->string('member_label', 60)->nullable();
            $table->boolean('member_selectable')->default(true);
            // Lower is tried first.
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->json('options')->nullable();
            $table->unsignedInteger('failure_count')->default(0);
            $table->timestamp('last_failed_at')->nullable();
            // The result of the latest health check, a small real prompt.
            $table->timestamp('last_checked_at')->nullable();
            $table->boolean('last_check_ok')->nullable();
            $table->unsignedInteger('last_check_latency_ms')->nullable();
            $table->string('last_check_message', 500)->nullable();
            $table->timestamps();

            $table->unique(['model_catalog_id', 'execution_provider', 'execution_model_id'], 'model_routes_unique_route');
            $table->index(['model_catalog_id', 'is_enabled', 'priority']);
        });
    }

    /**
     * Create the `ai_provider_credentials` table: a workspace's own API keys for
     * AI providers (bring your own key).
     *
     * `scope` shares a key with the whole team or keeps it personal to its creator.
     * The key itself is encrypted in `data`; `key_hint` is the masked form shown
     * in the interface.
     */
    private function createAiProviderCredentialsTable(): void
    {
        Schema::create('ai_provider_credentials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('execution_provider');
            $table->string('scope')->default('team');
            $table->boolean('is_default')->default(false);
            $table->string('name')->nullable();
            $table->text('data');
            $table->string('auth_method')->default('api_key');
            $table->timestamp('token_expires_at')->nullable();
            $table->string('key_hint', 32)->nullable();
            $table->string('validation_status')->default('unvalidated');
            $table->string('validation_message', 500)->nullable();
            $table->timestamp('last_validated_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'execution_provider']);
        });
    }

    /**
     * Create the `workspace_ai_key_policies` table: how a workspace combines its own
     * provider keys with the platform's.
     *
     * At most one row per workspace; without one the defaults apply.
     */
    private function createWorkspaceAiKeyPoliciesTable(): void
    {
        Schema::create('workspace_ai_key_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('platform_usage')->default('when_no_key');
            $table->boolean('allow_personal_keys')->default(true);
            $table->boolean('team_keys_cover_personal_assistants')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Create the `workspace_model_settings` table: a workspace's default model and
     * the models its members may use.
     *
     * At most one row per workspace; without one there is no default and every
     * model is allowed.
     */
    private function createWorkspaceModelSettingsTable(): void
    {
        Schema::create('workspace_model_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUuid('default_model_catalog_id')->nullable()->constrained('model_catalog')->nullOnDelete();
            $table->json('allowed_model_catalog_ids')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Create the `model_prices` table: what a backend model costs the platform per
     * million tokens.
     *
     * Keyed by provider and model id rather than by route, because one backend
     * model can serve several catalog entries and has a single price. Usage is
     * converted to dollars with these prices, then to credits.
     */
    private function createModelPricesTable(): void
    {
        Schema::create('model_prices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider');
            $table->string('model_id');
            $table->decimal('input_per_mtok', 12, 6);
            $table->decimal('output_per_mtok', 12, 6);
            $table->decimal('cache_read_per_mtok', 12, 6)->nullable();
            $table->decimal('cache_write_per_mtok', 12, 6)->nullable();
            $table->unsignedInteger('long_context_threshold')->nullable();
            $table->decimal('long_input_per_mtok', 12, 6)->nullable();
            $table->decimal('long_output_per_mtok', 12, 6)->nullable();
            $table->string('source')->default('estimate');
            $table->string('status')->default('unverified');
            $table->timestamp('verified_at')->nullable();
            $table->string('verified_by')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->unique(['provider', 'model_id']);
        });
    }

    /**
     * Create the `ai_endpoints` table: OpenAI-compatible endpoints added by an
     * operator.
     *
     * Covers a model the platform hosts itself (a vLLM or Ollama server, a private
     * gateway) and providers that are not in `config/ai.php`. Endpoints register as
     * AI providers at runtime, so adding one needs no deploy; routes refer to an
     * endpoint by its `slug`.
     */
    private function createAiEndpointsTable(): void
    {
        Schema::create('ai_endpoints', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 40)->unique();
            $table->string('name');
            $table->string('base_url');
            $table->text('api_key')->nullable();
            $table->boolean('is_enabled')->default(true);
            // Requests per minute from one workspace and from all together; null is unlimited.
            $table->unsignedInteger('workspace_requests_per_minute')->nullable();
            $table->unsignedInteger('total_requests_per_minute')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->boolean('last_check_ok')->nullable();
            $table->string('last_check_message', 500)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Create the `ai_provider_pauses` table: providers the platform has stopped
     * using.
     *
     * One switch for a leaked key, an outage or runaway cost, instead of disabling
     * every route by hand. A paused provider is skipped on the platform's keys
     * only: a workspace's own key for it keeps working.
     */
    private function createAiProviderPausesTable(): void
    {
        Schema::create('ai_provider_pauses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider')->unique();
            $table->string('reason', 500);
            $table->timestamp('paused_at');
            $table->timestamps();
        });
    }

    /**
     * Create the `model_price_versions` table: every price a backend model has had,
     * and when it applied.
     *
     * A version closes (`effective_to`) when the next one starts. Each AI call
     * records the version it was billed at, so past charges can be re-priced
     * exactly. Versions are kept after the price itself is deleted.
     */
    private function createModelPriceVersionsTable(): void
    {
        Schema::create('model_price_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('model_price_id')->nullable()->index();
            $table->string('provider');
            $table->string('model_id');
            $table->unsignedInteger('version');
            $table->decimal('input_per_mtok', 12, 6);
            $table->decimal('output_per_mtok', 12, 6);
            $table->decimal('cache_read_per_mtok', 12, 6)->nullable();
            $table->decimal('cache_write_per_mtok', 12, 6)->nullable();
            $table->unsignedInteger('long_context_threshold')->nullable();
            $table->decimal('long_input_per_mtok', 12, 6)->nullable();
            $table->decimal('long_output_per_mtok', 12, 6)->nullable();
            $table->string('status');
            $table->string('source');
            $table->string('changed_by')->nullable();
            $table->timestamp('effective_from');
            $table->timestamp('effective_to')->nullable();
            $table->timestamps();

            $table->index(['provider', 'model_id', 'effective_from']);
        });
    }

    /**
     * Create the `ai_provider_settings` table: the super admin's settings for each
     * bring-your-own-key provider.
     *
     * Decides whether customers may use their own key for it, whether one-click
     * connect is offered, and how it is listed. `config/byok.php` still defines the
     * providers; one without a row keeps its config defaults.
     */
    private function createAiProviderSettingsTable(): void
    {
        Schema::create('ai_provider_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider')->unique();
            $table->boolean('byok_enabled')->default(true);
            $table->boolean('connect_enabled')->nullable();
            $table->boolean('featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->nullable();
            $table->string('free_tier_note', 200)->nullable();
            $table->string('disabled_message', 300)->nullable();
            $table->text('connect_client_id')->nullable();
            $table->text('connect_client_secret')->nullable();
            $table->foreignUuid('updated_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Create the `workspace_model_preferences` table: where a workspace has chosen
     * to run a model.
     *
     * Either one of the platform's routes (`model_route_id`) or the workspace's own
     * key for a provider (`own_key_provider`); neither means Automatic. `strict`
     * forbids falling back to another source. Removing the route returns the choice
     * to Automatic.
     */
    private function createWorkspaceModelPreferencesTable(): void
    {
        Schema::create('workspace_model_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('model_catalog_id')->constrained('model_catalog')->cascadeOnDelete();
            $table->foreignUuid('model_route_id')->nullable()->constrained('model_routes')->nullOnDelete();
            $table->string('own_key_provider', 60)->nullable();
            $table->boolean('strict')->default(false);
            $table->foreignUuid('set_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workspace_id', 'model_catalog_id']);
        });
    }
};
