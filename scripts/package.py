"""Build the Sonic backend source ZIP without copying the working directory."""

import argparse
import os
import subprocess
from pathlib import Path, PurePosixPath
from zipfile import ZIP_DEFLATED, ZipFile

ROOT = Path(__file__).resolve().parents[1]
FILES = {
    ".editorconfig", ".env.example", ".gitattributes", ".gitignore", "README.md",
    "artisan", "composer.json", "composer.lock", "package.json", "phpunit.xml",
    "requirements-excel.txt", "vite.config.js", "bootstrap/app.php", "bootstrap/providers.php",
    "public/.htaccess", "public/favicon.ico", "public/index.php", "public/robots.txt",
    "public/sonic.css", "public/sonic.js", "scripts/products.py", "database/.gitignore",
}
SOURCE = {
    "app": {".php"}, "lang": {".php"}, "config": {".php"}, "database": {".php"},
    "resources": {".php", ".css", ".js"}, "routes": {".php"}, "tests": {".php"},
}


def forbidden(name):
    path = PurePosixPath(name.lower())
    if path.as_posix() == "backend/.env.example":
        return False
    if any(part.startswith(".env") or part in {"..", "node_modules", "__pycache__"}
           for part in path.parts):
        return True
    if path.name in {"auth.json", ".phpunit.result.cache"} or ".sqlite" in path.name:
        return True
    if path.suffix in {".cnf", ".key", ".pem", ".p12", ".pfx", ".log", ".sql", ".zip"}:
        return True
    if path.as_posix().startswith(("backend/storage/", "backend/bootstrap/cache/")):
        return path.name != ".gitignore"
    return path.as_posix().startswith(("backend/vendor/", "backend/public/storage/"))


def allowed(name):
    if not name.startswith("backend/") or "\\" in name or forbidden(name):
        return False
    path = PurePosixPath(name).relative_to("backend")
    if path.as_posix() in {
        "public/images/sonic-logo.png", "public/images/delivery.webp",
        "public/images/lucide-license.txt", "public/fonts/inter-license.txt", "public/fonts/plex-license.txt",
        "public/fonts/inter-latin-wght-normal.woff2",
        *(f"public/fonts/ibm-plex-sans-arabic-arabic-{weight}-normal.woff2" for weight in (400, 500, 600, 700)),
    }:
        return True
    if path.as_posix() in FILES:
        return True
    if path.name == ".gitignore" and path.as_posix().startswith(("storage/", "bootstrap/cache/")):
        return True
    return len(path.parts) > 1 and path.suffix in SOURCE.get(path.parts[0], set())


def paths(*args):
    raw = subprocess.check_output(["git", *args], cwd=ROOT)
    return [os.fsdecode(item) for item in raw.split(b"\0") if item]


def build(root, names, output):
    files = sorted({name for name in names if allowed(name)})
    required = {"backend/" + name for name in FILES}
    if not required.issubset(files) or "backend/tests/bootstrap.php" not in files:
        raise ValueError("Incomplete backend source tree")
    for name in files:
        file = root / name
        if file.resolve(strict=True) != file or not file.is_file():
            raise ValueError("Refusing linked or non-regular source file")
    output.parent.mkdir(parents=True, exist_ok=True)
    with ZipFile(output, "x", compression=ZIP_DEFLATED) as archive:
        for name in files:
            archive.write(root / name, name)
    print(f"Packaged {len(files)} backend files")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    options = parser.add_mutually_exclusive_group()
    options.add_argument("--check-staged", action="store_true")
    options.add_argument("--include-untracked", action="store_true")
    args = parser.parse_args()
    if args.check_staged:
        staged = paths("diff", "--cached", "--name-only", "--diff-filter=ACMRT", "-z")
        if any(map(forbidden, staged)):
            raise SystemExit("Blocked a private or generated file in the index.")
    else:
        extra = ["--others", "--exclude-standard"] if args.include_untracked else []
        names = paths("ls-files", "-z", "--cached", *extra, "--", "backend")
        build(ROOT, names, ROOT / "dist/sonic-backend.zip")
