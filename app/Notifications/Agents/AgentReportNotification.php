<?php

namespace App\Notifications\Agents;

use Agent1o1\Toolbox\Documents\DocumentRenderer;
use App\Enums\Notifications\NotificationType;
use App\Models\Agents\Agent;
use App\Models\Runs\Run;
use App\Models\Triggers\Trigger;
use App\Notifications\AppNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Throwable;

/**
 * A scheduled agent's report, sent to the members its trigger names
 * (`config.email_report.recipients`): "every Monday, summarise the pipeline
 * and email it to the sales team".
 *
 * The email carries the whole report, rendered from the agent's Markdown,
 * and, when the trigger asks, the same report as a PDF attachment. The bell
 * gets a short preview linking to the conversation.
 */
class AgentReportNotification extends AppNotification
{
    /**
     * The most report text an email carries. The rest is in the app, which
     * the email links to, and in the PDF.
     */
    public const int MAX_EMAIL_CHARACTERS = 20000;

    public readonly string $report;

    public readonly string $subject;

    public readonly bool $attachPdf;

    public function __construct(Run $run, Agent $agent, Trigger $trigger)
    {
        $settings = is_array($trigger->config['email_report'] ?? null) ? $trigger->config['email_report'] : [];
        $subject = trim((string) ($settings['subject'] ?? ''));

        $this->report = trim((string) ($run->output['text'] ?? ''));
        $this->subject = $subject !== '' ? Str::limit($subject, 200, '') : "{$agent->name}: your report";
        $this->attachPdf = (bool) ($settings['attach_pdf'] ?? false);

        parent::__construct(
            workspace: $run->workspace,
            type: NotificationType::AgentReportReady,
            title: $this->subject,
            body: Str::limit(self::plain($this->report), 300),
            data: [
                'agent_id' => $agent->id,
                'agent_session_id' => $run->runnable_id,
                'run_id' => $run->id,
                'trigger_id' => $trigger->id,
            ],
        );
    }

    /**
     * One report is sent once, however often its listener runs.
     */
    public function idempotencyKey(): ?string
    {
        return 'agent-report:'.$this->data['run_id'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = $this->mailMessage($notifiable)
            ->subject($this->subject.' - '.now()->toFormattedDayDateString());

        // Rendered here rather than left to the mail template, which folds
        // each line onto one and would flatten lists and tables. Raw HTML in
        // the report is stripped and unsafe links dropped: the text is what
        // a model wrote. The mail theme's `table` class gives its tables
        // borders and spacing.
        $html = Str::markdown(Str::limit($this->report, self::MAX_EMAIL_CHARACTERS, ''), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $mail->line(new HtmlString('<div class="table">'.trim($html).'</div>'));

        if (mb_strlen($this->report) > self::MAX_EMAIL_CHARACTERS) {
            $mail->line($this->attachPdf ? '*The report continues in the attached PDF.*' : '*The report continues in the app.*');
        }

        if ($this->attachPdf) {
            $this->attachPdfTo($mail);
        }

        return $this->withAction($mail);
    }

    /**
     * A PDF that can't be made doesn't stop the email: the report is in its
     * body either way.
     */
    private function attachPdfTo(MailMessage $mail): void
    {
        try {
            $pdf = app(DocumentRenderer::class)->pdf('# '.str_replace("\n", ' ', $this->subject)."\n\n".$this->report);
        } catch (Throwable $exception) {
            report($exception);

            return;
        }

        $mail->attachData($pdf, (Str::slug($this->subject) ?: 'report').'.pdf', ['mime' => 'application/pdf']);
    }

    /**
     * The report as one line of plain text, for the bell's preview.
     */
    private static function plain(string $markdown): string
    {
        $text = (string) preg_replace(['/^\s{0,3}(#{1,6}|[-*+]|\d+\.|>)\s+/m', '/[*_`|]+/', '/\[([^\]]*)\]\([^)]*\)/'], ['', '', '$1'], $markdown);

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
