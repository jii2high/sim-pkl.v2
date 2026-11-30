<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Base class for every discovered seeder. Lower priority runs first; ties are
 * broken by class name so the order is stable. Override $priority in the
 * subclass when it must run before or after its siblings.
 */
abstract class OrderedSeeder extends Seeder
{
    public int $priority = 100;
}
