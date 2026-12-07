<?php
/**
 * How one step of the connection test went.
 *
 * @package   SugarCommerce\S3
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\S3\Models;

/**
 * How one step of the connection test went.
 *
 * @since 1.0.0
 */
final readonly class ProbeStep {

	/**
	 * Record a step.
	 *
	 * @since 1.0.0
	 *
	 * @param ProbeCheck      $check   What was tried.
	 * @param ProbeFault|null $fault   What went wrong, or null when it passed.
	 * @param int             $status  The HTTP status that decided it, or 0.
	 * @param string          $detail  For Unreachable, the transport's reason
	 *                                 (for a log); for Elsewhere, the region
	 *                                 storage named; for CorsPolicy, the
	 *                                 policy's reason; for CorsOrigin, the
	 *                                 origin. Otherwise storage's own words.
	 * @param string          $message What happened, in a sentence for the
	 *                                 person fixing it. Translated; escape
	 *                                 it where it is shown.
	 * @param string          $note    Something worth knowing about a step
	 *                                 that passed, or ''.
	 * @param string          $code    Storage's own error code, or ''.
	 * @param string          $fix     For a CORS fault, the rules to paste
	 *                                 into the provider's console, as JSON:
	 *                                 the bucket's whole policy with the
	 *                                 upload rule added when it could be
	 *                                 read, else the upload rule alone.
	 */
	public function __construct(
		public ProbeCheck $check,
		public ?ProbeFault $fault = null,
		public int $status = 0,
		public string $detail = '',
		public string $message = '',
		public string $note = '',
		public string $code = '',
		public string $fix = '',
	) {}

	/**
	 * Whether the step passed.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function ok(): bool {
		return null === $this->fault;
	}

	/**
	 * Whether the step stopped the test: it failed, and not merely with a
	 * warning (ProbeFault::stops()).
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function stopped(): bool {
		return null !== $this->fault && $this->fault->stops();
	}

	/**
	 * The step for a REST answer or a script.
	 *
	 * @since 1.0.0
	 *
	 * @return array{check: string, label: string, ok: bool, fault: string, status: int, message: string, note: string, code: string, fix: string}
	 */
	public function to_array(): array {
		return array(
			'check'   => $this->check->value,
			'label'   => $this->check->label(),
			'ok'      => $this->ok(),
			'fault'   => null === $this->fault ? '' : $this->fault->value,
			'status'  => $this->status,
			'message' => $this->message,
			'note'    => $this->note,
			'code'    => $this->code,
			'fix'     => $this->fix,
		);
	}
}
