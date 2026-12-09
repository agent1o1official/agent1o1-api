<?php

namespace Agent1o1\ApiClient\Tests;

use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Boots a minimal Laravel application so the HTTP client, its fakes and events are available.
 */
abstract class TestCase extends Orchestra {}
