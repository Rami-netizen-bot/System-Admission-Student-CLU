# 1. Check your current branch and changed files
git branch
git status

# 2. Switch to the hotfix branch
git checkout hotfix

# 3. Stage the fixed frontend files and README.md
git add README.md frontend/src/

# 4. Commit with a clear hotfix message
git commit -m "fix(frontend): resolve view, layout, and api import paths after folder refactor" -m "- Update subfolder view paths in src/router/index.ts
- Fix relative '../../services/api' and '../../layouts/AuthLayout.vue' imports in nested views
- Document hotfix report in README.md"

# 5. Push hotfix to GitHub
git push -u origin hotfix

