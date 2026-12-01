<?php

use Yllumi\Sayagi\libraries\Migration;

// Phinx configuration for project-level (app) migrations.
// Sayagi's `migrate` / `db:seed` commands own vendor + plugin migrations;
// use `composer migrate:app` / `composer seed:app` for this directory.
return (new Migration())->getConfig();
