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
 * A database for tests that stops at one write to one table, and is the real one for everything else.
 *
 * Every write of the plugin outside a transaction is a place where a request may end, and one process
 * cannot be ended there otherwise.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class failing_database {
    /**
     * Constructor.
     *
     * @param \moodle_database $real The database behind this one.
     * @param string $verb How the names of the methods that fail begin: 'insert', 'delete'.
     * @param string $table The table they fail on.
     */
    public function __construct(
        /** @var \moodle_database The database behind this one. */
        private readonly \moodle_database $real,
        /** @var string How the names of the methods that fail begin. */
        private readonly string $verb,
        /** @var string The table they fail on. */
        private readonly string $table,
    ) {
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
        global $DB;

        $real = $DB;
        $DB = new self($real, $verb, $table);
        try {
            $step();
        } catch (\dml_write_exception $e) {
            return $e->error === 'stopped by the test';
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
        if (str_starts_with($name, $this->verb) && ($arguments[0] ?? null) === $this->table) {
            throw new \dml_write_exception('stopped by the test');
        }

        return $this->real->$name(...$arguments);
    }
}
