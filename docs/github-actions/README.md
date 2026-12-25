# GitHub Actions CI (activate once)

The workflow is kept here because it must be added by the repository owner.

To activate it, copy `ci.yml` to `.github/workflows/ci.yml`, commit and push:

```bash
mkdir -p .github/workflows
cp docs/github-actions/ci.yml .github/workflows/ci.yml
git add .github/workflows/ci.yml
git commit -m "ci: activate GitHub Actions"
git push
```

It then runs on every push and pull request to `master`: PHP 8.4 tests
(`php artisan test`, SQLite) plus a production frontend build (`npm run build`).
