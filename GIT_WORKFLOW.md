# Git Workflow

The assignment requires a meaningful commit history. Do not commit the entire project in one final commit.

Suggested sequence:

```bash
git init
git branch -M main
git add composer.json .gitignore .env.example artisan bootstrap config routes
git commit -m "chore: initialize Laravel API project"

git add app/Models database/migrations
git commit -m "feat: add clinic models and database structure"

git add database/seeders config/permission.php
git commit -m "feat: seed roles permissions and demo users"

git add app/Http/Requests app/Http/Resources app/Http/Middleware app/Support
git commit -m "feat: add API validation resources and response format"

git add app/Http/Controllers/Api/AuthController.php routes/api.php
git commit -m "feat: add JWT authentication endpoints"

git add app/Policies app/Services app/Http/Controllers/Api
git commit -m "feat: implement appointment booking and medical record rules"

git add ANALYSIS.md DESIGN.md README.md RUN.md postman GIT_WORKFLOW.md
git commit -m "docs: add analysis design run guide and Postman collection"
```

Create a remote repository on GitHub, then connect and push:

```bash
git remote add origin https://github.com/YOUR-USERNAME/dental-clinic-api.git
git push -u origin main
```

Replace the URL with the repository URL you actually create. Do not commit `.env`, `vendor/`, or generated secrets.
