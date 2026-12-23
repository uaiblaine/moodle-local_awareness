<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_awareness;

/**
 * A database for tests that stops at one write to one table, or lets another request run right before
 * it, and is the real one for everything else.
 *
 * Every write of the plugin outside a transaction is a place where a request may end or another one
 * come in between, and one process cannot do either there otherwise. Inside a transaction only the
 * first is a true picture: the other request would see what no other connection does.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class failing_database {
    /** @var bool Whether the other request has run. */
    private bool $met = false;

    /** @var bool Whether nothing is written any more once a write has failed. */
    private bool $dies = false;

    /**
     * Constructor.
     *
     * @param \moodle_database $real The database behind this one.
     * @param string $verb How the names of the methods that fail begin: 'insert', 'delete'.
     * @param string $table The table they fail on.
     * @param \Closure|null $during What runs before the first of them, which then does not fail.
     */
    public function __construct(
        /** @var \moodle_database The database behind this one. */
        private readonly \moodle_database $real,
        /** @var string How the names of the methods that fail begin. */
        private readonly string $verb,
        /** @var string The table they fail on. */
        private readonly string $table,
        /** @var \Closure|null What runs before the first of them, which then does not fail. */
        private ?\Closure $during = null,
    ) {
    }

    /**
     * Run a step, and another one right before the first write it makes to a table.
     *
     * @param string $verb How the names of the methods begin.
     * @param string $table The table; empty for a method that takes none.
     * @param \Closure $during The other step, on the real database.
     * @param \Closure $step The step.
     * @return bool True when the step made such a write, and so the other one ran.
     */
    public static function meets(string $verb, string $table, \Closure $during, \Closure $step): bool {
        global $DB;

        $real = $DB;
        $met = false;
        $proxy = new self($real, $verb, $table, static function () use ($real, $during, &$met): void {
            global $DB;

            $proxy = $DB;
            $DB = $real;
            try {
                $met = true;
                $during();
            } finally {
                $DB = $proxy;
            }
        });
        $DB = $proxy;
        try {
            $step();
        } finally {
            $DB = $real;
        }

        return $met;
    }

    /**
     * Run a step with this database in place, and say whether it was stopped.
     *
     * @param string $verb How the names of the methods that fail begin.
     * @param string $table The table they fail on.
     * @param \Closure $step The step.
     * @return bool True when the step reached the write that fails.
     */
    public static function stops(string $verb, string $table, \Closure $step): bool {
        return self::run_until($verb, $table, $step, false);
    }

    /**
     * Run a step that is killed at a write: what it would do about the failure is not done either.
     *
     * @param string $verb How the names of the methods that fail begin.
     * @param string $table The table they fail on.
     * @param \Closure $step The step.
     * @return bool True when the step reached the write that fails.
     */
    public static function dies(string $verb, string $table, \Closure $step): bool {
        return self::run_until($verb, $table, $step, true);
    }

    /**
     * Run a step until its first write to a table.
     *
     * @param string $verb How the names of the methods that fail begin.
     * @param string $table The table they fail on.
     * @param \Closure $step The step.
     * @param bool $dies Whether every later write fails too.
     * @return bool True when the step reached the write that fails.
     */
    private static function run_until(string $verb, string $table, \Closure $step, bool $dies): bool {
        global $DB;

        $real = $DB;
        $DB = new self($real, $verb, $table);
        $DB->dies = $dies;
        try {
            $step();
        } catch (\moodle_exception $e) {
            // Core's file storage reports the failed insert of a file as an exception of its own.
            if (!str_contains($e->getMessage() . $e->debuginfo, 'stopped by the test')) {
                throw $e;
            }
            return true;
        } finally {
            $DB = $real;
        }

        return false;
    }

    /**
     * Pass a call on, or stop there.
     *
     * @param string $name The method.
     * @param array $arguments Its arguments.
     * @return mixed What the database answers.
     */
    public function __call(string $name, array $arguments): mixed {
        if ($this->dies && $this->met && preg_match('/^(insert|update|delete|set_field)/', $name)) {
            throw new \dml_write_exception('stopped by the test');
        }
        if (str_starts_with($name, $this->verb) && ($arguments[0] ?? '') === $this->table) {
            if ($this->met) {
                return $this->real->$name(...$arguments);
            }
            if ($this->during === null) {
                $this->met = $this->dies;
                throw new \dml_write_exception('stopped by the test');
            }
            $this->met = true;
            ($this->during)();
        }

        return $this->real->$name(...$arguments);
    }
}
