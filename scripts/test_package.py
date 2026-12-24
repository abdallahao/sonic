import unittest
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile

from package import FILES, allowed, build, forbidden


class PackageTest(unittest.TestCase):
    def test_private_and_generated_files_are_refused_even_if_tracked(self):
        for name in (
            ".env", ".env.production", "app/.env.php", "vendor/autoload.php",
            ".phpunit.result.cache", "storage/logs/laravel.log", "storage/framework/views/one.php",
            "bootstrap/cache/config.php", "database/dev.sqlite", "public/storage/file.php",
            "node_modules/tool.js", "auth.json", "config/private.pem", "db.sql",
        ):
            with self.subTest(name=name):
                self.assertTrue(forbidden("backend/" + name))
                self.assertFalse(allowed("backend/" + name))

    def test_nested_vendor_controllers_and_empty_runtime_directories_survive(self):
        for name in ("lang/ar/api.php", "public/sonic.js", ".env.example", "app/Http/Controllers/Vendor/ProductController.php",
                     "storage/logs/.gitignore", "bootstrap/cache/.gitignore", "scripts/products.py"):
            self.assertTrue(allowed("backend/" + name))

    def test_panel_assets_are_explicitly_allowed(self):
        for asset in ("images/sonic-logo.png", "images/delivery.webp", "fonts/inter-latin-wght-normal.woff2",
                      "fonts/ibm-plex-sans-arabic-arabic-600-normal.woff2"):
            self.assertTrue(allowed("backend/public/" + asset))
        self.assertFalse(allowed("backend/public/images/user-upload.png"))

    def test_archive_reads_only_selected_files(self):
        with TemporaryDirectory() as tmp:
            root = Path(tmp).resolve()
            names = {"backend/" + name for name in FILES} | {"backend/tests/bootstrap.php"}
            for name in names:
                (root / name).parent.mkdir(parents=True, exist_ok=True)
                (root / name).touch()
            output = root / "test.zip"
            build(root, names | {"backend/.env", "backend/public/extra.php", "worker.py"}, output)
            with ZipFile(output) as archive:
                self.assertEqual(set(archive.namelist()), names)

    def test_empty_git_index_fails_closed(self):
        with self.assertRaises(ValueError):
            build(Path.cwd(), [], Path("unused.zip"))
