<?php

declare(strict_types=1);

// Without it, Castor 1.8+ prints a deprecation on every task.
defined('CASTOR_USE_CHDIR') || define('CASTOR_USE_CHDIR', true);

use function Castor\guard_min_version;
use function Castor\import;

guard_min_version('v1.7.0');

import(__DIR__.'/.castor/');
