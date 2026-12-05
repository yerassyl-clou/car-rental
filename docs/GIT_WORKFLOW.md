# Git workflow

## База для задач

`endterm-foundation-v1` указывает на принятую версию foundation `06a5070` и служит исторической отметкой. Тег не перемещается. `midterm-v1.0` хранит снимок Midterm. Канонические ссылки на задания открываются на `main`. Основой для новых feature-веток служит текущий `origin/develop` после синхронизации согласованных инструкций.

## Публикация инструкций

1. Откройте отдельный PR с документацией в `main`. Yerassyl проверяет договоры и задания перед слиянием.
2. После принятия PR перенесите утверждённую документацию в `develop`. Если develop является предком main, откройте PR `main` → `develop` и объедините merge commit либо fast-forward, чтобы принятый коммит из main остался в истории develop. Если ветки разошлись, проверьте `git log --oneline origin/develop..origin/main`. Если все изменения диапазона согласованы для develop, используйте тот же PR. Если в диапазоне есть другие изменения, перенесите только принятые коммиты документации через `git cherry-pick -x` в отдельной ветке от `origin/develop` и откройте PR в `develop`.
3. После синхронизации откройте три README заданий на main и проверьте, что актуальный develop содержит те же инструкции. Команда `git diff origin/main origin/develop -- AGENTS.md CLAUDE.md docs/CODING_STANDARDS.md docs/DEFENSE_GUIDE.md docs/contracts/API.md docs/task-yerassyl/README.md docs/task-danaya/README.md docs/task-sabit/README.md` позволяет проверить расхождения после fetch. Сообщите участникам проверенный SHA develop.

## Начало работы

Сначала проверьте `git status --short --branch` и `git remote -v`. Сохраните текущую работу своим коммитом или используйте отдельный worktree. Из чистого рабочего дерева, после публикации инструкций в develop:

```sh
git fetch origin --tags
git merge-base --is-ancestor endterm-foundation-v1 origin/develop
git show origin/develop:docs/CODING_STANDARDS.md
git switch --no-track -c feature/catalog-booking origin/develop
```

Если команда проверки предка завершается ошибкой или обновлённого стандарта в develop ещё нет, дождитесь синхронизации. Последняя команда — пример для Danaya. Yerassyl использует `feature/core-auth`, Sabit — `feature/admin-profile`. Если своя feature-ветка уже существует на сервере, но отсутствует локально, сначала откройте её через `git switch --track origin/<ваша-ветка>`.

## Синхронизация начатой ветки

С чистым деревом перейдите на свою feature-ветку, получите обновления и проверьте, что её история включает foundation.

```sh
git fetch origin --tags
git switch feature/catalog-booking
git merge-base --is-ancestor endterm-foundation-v1 HEAD
git status --short --branch
git merge origin/develop
git diff --check origin/develop...HEAD
git diff --name-only origin/develop...HEAD
git push -u origin HEAD
```

Если серверная копия вашей feature-ветки содержит новые коммиты, до merge develop включите их командой `git merge origin/<ваша-ветка>` и проверьте результат. Если конфликт неясен, `git merge --abort` возвращает чистое дерево к состоянию до merge. Для конфликтов общего контракта свяжитесь с Yerassyl. Если проверка предка foundation завершилась ошибкой, сохраните старую ветку, создайте ветку от актуального develop и перенесите только отобранные коммиты Endterm через `git cherry-pick -x <SHA>`. Это относится и к старым веткам Midterm `feature/admin`, `feature/auth` и `feature/catalog`.

## PR участника и интеграция

- Коммитьте свои файлы под своей Git identity. PR feature-ветки направляйте в `develop`. В PR перечислите изменённые файлы, SQL ID, сетевые и серверные проверки, скриншоты при изменении UI и известные ограничения.
- Приёмка требует всего объёма задания, [beginner-level кода](CODING_STANDARDS.md), русских комментариев, читаемого SQL, серверной валидации и защиты, соответствующих тест-кейсов и проверки с выключенным JS. Добавьте свой `EXPLANATION.md` и будьте готовы объяснить жизненный цикл основных операций. [Руководство по защите](DEFENSE_GUIDE.md)
- Общий контракт обновляйте отдельным PR с Yerassyl. Согласуйте новую версию и обновите связанные документы, код и тесты. Опубликуйте инструкции синхронизации участникам.
- После приёмки модулей Yerassyl проводит регрессию и открывает PR `develop` → `main`. Развёртывание выполняет Yerassyl после интеграции. Сохраняйте ветки и историю до защиты. Прямой push в `main`, force push и merge без согласованного ревью запрещены.
