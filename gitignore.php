<?php
$additions = <<<'TXT'

# --- local backups created during content work (kept on disk, not in git) ---
*.bak-*
*.bak

# --- local DB snapshots and content dumps ---
/storage/backups/

# --- one-off maintenance scripts kept in the project root ---
/add_home_collection.php
/add_home_collection.php.bak-*
/dump.php
/casecheck.php
/checkbackup.php
/fix_addr.php
/fix_centre_copy.php
/fix_leftovers.php
/fix_news_note.php
/fix_tech.php
/migration.php
/patch1.php
/patch2.php
/patch_booking.php
/patch_blogs.php
/patch_centre.php
/patch_hub2.php
/patch_leftover_views.php
/patch_leftover2.php
/patch_packages.php
/patch_pkg2.php
/patch_related.php
/patch_tiles.php
/peak.php
/probe2.php
/scan.php
/seed_about.php
/seed_blogs.php
/seed_centres.php
/seed_depts.php
/seed_depts_template.php
/seed_finddoctor.php
/seed_home.php
/seed_news.php
/seed_packages.php
/seed_step10.php
/seed_dept_meta.php

# --- environment backups ---
/.env.bak-*
TXT;
$f = '.gitignore';
copy($f, $f.'.bak-git-'.date('Ymd-His'));
$c = file_get_contents($f);
if (strpos($c, '*.bak-*') === false) {
    file_put_contents($f, rtrim($c)."\n".$additions."\n");
    echo "gitignore updated\n";
} else {
    echo "gitignore already updated\n";
}
