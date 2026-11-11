<?php

namespace App\Presentation\Http\Requests;

/**
 * Query for possible duplicates of a claim that has not been submitted yet.
 *
 * It takes exactly the fields of a submission and validates them with the
 * same rules, so a check and the real submission can never disagree about
 * what a valid claim is.
 */
class CheckDuplicateClaimRequest extends SubmitClaimRequest {}
