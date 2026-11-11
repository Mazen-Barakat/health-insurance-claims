<?php

namespace App\Presentation\Http\Controllers;

/**
 * Base class for API controllers.
 *
 * Controllers only translate between HTTP and the application layer:
 * they read validated input, call a use case or query, and wrap the
 * result in an API resource. Business rules never live here.
 */
abstract class Controller {}
