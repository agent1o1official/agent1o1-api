<?php

namespace App\Http\Controllers\Api\Internal\V1\Billing;

use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Internal\V1\Billing\InvoiceResource;
use App\Http\Responses\ApiResponse;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\Contracts\PaymentGatewayDriver;
use App\Services\Billing\Gateways\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Pagination\CursorPaginator;

/**
 * The workspace's billing history: what its gateway actually charged, as
 * opposed to `CreditController`'s ledger, which is what the workspace
 * consumed.
 *
 * Every read here is a live gateway call rather than a local mirror:
 * invoices are the gateway's record, and a copy in our database would only
 * be a second source of truth to keep in sync. The cost is that these
 * endpoints fail when the gateway does, which is the right trade for a
 * settings screen.
 *
 * Invoices come from the gateway the workspace is billed through
 * (`Workspace::billingGateway()`).
 */
class InvoiceController extends Controller
{
    public function __construct(private readonly GatewayManager $gateways) {}

    /**
     * Past invoices, newest first, including still-open ones: an unpaid
     * invoice is precisely what a customer needs to see when a charge has
     * failed, so this deliberately doesn't filter to paid only.
     *
     * Cursor-paginated because the gateways' list APIs are: they have no
     * total count, so the client walks `next_cursor` rather than asking for
     * page 7. A workspace that never paid has no customer at any gateway and
     * gets an empty list: the common case for a Free workspace.
     */
    public function index(Request $request, Workspace $workspace)
    {
        $this->requirePermission(Permission::BillingView);

        $driver = $this->driverFor($workspace);
        $perPage = $this->perPage($request, 24);

        $invoices = $driver !== null
            ? $driver->invoices($workspace, $perPage, $request->query('cursor'))
            : new CursorPaginator([], $perPage);

        return ApiResponse::cursorPaginated(InvoiceResource::collection($invoices));
    }

    /**
     * A preview of the next charge, so the customer can see what is coming
     * before it lands. Null whenever there is nothing to preview: no live
     * subscription to project forward.
     */
    public function upcoming(Workspace $workspace)
    {
        $this->requirePermission(Permission::BillingView);

        $invoice = $this->driverFor($workspace)?->upcomingInvoice($workspace);

        return ApiResponse::success([
            'invoice' => $invoice ? InvoiceResource::make($invoice) : null,
        ]);
    }

    /**
     * A single invoice.
     *
     * An id belonging to another workspace is answered with 404, not 403, so
     * the endpoint never confirms that someone else's invoice id exists.
     * This matches `Controller::ensureBelongsToWorkspace()`, which aborts 404
     * for the same reason on every other resource.
     */
    public function show(Workspace $workspace, string $invoiceId)
    {
        $this->requirePermission(Permission::BillingView);

        $invoice = $this->driverFor($workspace)?->findInvoice($workspace, $invoiceId);

        // Returned directly rather than via `abort(404)`, whose global handler
        // renders "Endpoint not found": true of a bad route, misleading here.
        if ($invoice === null) {
            return ApiResponse::notFound('Invoice not found.');
        }

        return ApiResponse::success(['invoice' => InvoiceResource::make($invoice)]);
    }

    private function driverFor(Workspace $workspace): ?PaymentGatewayDriver
    {
        $gateway = $workspace->billingGateway();

        if ($gateway === null) {
            return null;
        }

        $driver = $this->gateways->driver($gateway);

        return $driver->isConfigured() ? $driver : null;
    }
}
