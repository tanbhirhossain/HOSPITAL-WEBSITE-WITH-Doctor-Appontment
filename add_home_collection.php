<?php
$stamp = date('Ymd-His');

/* ------------------------------------------------- 1. controller method */
$f = 'modules/FRONTEND/Http/Controllers/PageController.php';
copy($f, $f.'.bak-hsc-'.$stamp);
$c = file_get_contents($f);
$anchor = "    public function emergency(): Response\n";
$method = <<<'PHPCODE'
    /**
     * Home sample collection. Copy comes from `home_collection.*` page
     * sections; the request form posts to the appointment store so a
     * collection request lands in the same queue as any other booking.
     */
    public function homeCollection(): Response
    {
        return Inertia::render('FRONTEND::HomeCollection', [
            'copy' => PageContent::copy('home_collection'),
            'contact' => [
                'hotline' => PageContent::setting('hotline.number', '10699'),
                'email' => PageContent::setting('email', 'info@amzhospitalbd.com'),
                'address' => PageContent::setting('address')
                    ?: 'Cha-80/3, Shadhinota Sarani, Progati Sarani Road, Uttar Badda, Dhaka-1212',
            ],
        ]);
    }

PHPCODE;
$c = str_replace($anchor, $method.$anchor, $c, $n1);
file_put_contents($f, $c);
echo "controller: $n1\n";

/* ------------------------------------------------------------- 2. route */
$f = 'modules/FRONTEND/Routes/web.php';
copy($f, $f.'.bak-hsc-'.$stamp);
$c = file_get_contents($f);
$anchor = "    Route::get('/about', [PageController::class, 'about'])->name('about');\n";
$add = "    Route::get('/about', [PageController::class, 'about'])->name('about');\n"
     . "    Route::get('/blood/home-collections', [PageController::class, 'homeCollection'])\n"
     . "        ->name('home-collection');\n";
$c = str_replace($anchor, $add, $c, $n2);
file_put_contents($f, $c);
echo "route: $n2\n";

/* -------------------------------------- 3. drop the footer Journal link */
$f = 'modules/FRONTEND/Resources/js/Layouts/Footer.vue';
copy($f, $f.'.bak-hsc-'.$stamp);
$c = file_get_contents($f);
$c = str_replace("          <Link href=\"/blogs\">Journal</Link>\n", "", $c, $n3);
file_put_contents($f, $c);
echo "journal link removed: $n3\n";
