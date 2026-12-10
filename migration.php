<?php
$dir = 'modules/FRONTEND/Database/Migrations';
$file = $dir.'/2026_12_10_120000_add_technology_type_to_department_contents.php';
$php = <<<'PHPFILE'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The department page has a "Advanced Care, Supported by Modern Technology"
 * block that lists the tests and facilities used in that department. Those
 * rows need their own `type` so they are not duplicated into Care & Services.
 *
 * SQLite cannot alter a CHECK constraint in place, so the table is rebuilt.
 */
return new class extends Migration
{
    private array $types = ['service', 'condition', 'package', 'faq', 'technology'];

    public function up(): void
    {
        $this->rebuild($this->types);
    }

    public function down(): void
    {
        DB::table('department_contents')->where('type', 'technology')->delete();
        $this->rebuild(['service', 'condition', 'package', 'faq']);
    }

    private function rebuild(array $types): void
    {
        $list = "'".implode("', '", $types)."'";

        Schema::disableForeignKeyConstraints();

        if (Schema::hasTable('department_contents__new')) {
            Schema::drop('department_contents__new');
        }

        DB::statement("CREATE TABLE department_contents__new (
            \"id\" integer primary key autoincrement not null,
            \"department_id\" integer not null,
            \"type\" varchar check (\"type\" in ($list)) not null,
            \"title\" varchar not null,
            \"body\" text,
            \"sort_order\" integer not null default '0',
            \"is_active\" tinyint(1) not null default '1',
            \"created_at\" datetime,
            \"updated_at\" datetime,
            \"translations\" text,
            foreign key(\"department_id\") references \"departments\"(\"id\") on delete cascade
        )");

        DB::statement('INSERT INTO department_contents__new SELECT id, department_id, type, title, body, sort_order, is_active, created_at, updated_at, translations FROM department_contents');
        Schema::drop('department_contents');
        DB::statement('ALTER TABLE department_contents__new RENAME TO department_contents');

        DB::statement('CREATE INDEX department_content_lookup ON department_contents (department_id, type, sort_order)');
        DB::statement('CREATE INDEX department_contents_type_index ON department_contents (type)');

        Schema::enableForeignKeyConstraints();
    }
};
PHPFILE;
file_put_contents($file, $php);
echo "wrote $file\n";
