# Contributing

Corrections and new skills are welcome. The skills tell an AI agent how to write code, so a wrong rule spreads into every app that uses it: accuracy matters more than coverage.

## Setup

```bash
git clone https://github.com/Omar-AAyman/laravel-arabic-skills.git
cd laravel-arabic-skills
composer install
vendor/bin/phpunit
claude plugin validate . --strict   # needs Claude Code installed
```

## Layout

- `plugins/laravel-arabic/skills/<skill>/SKILL.md`: what the agent reads. Keep it short; move long material into `references/`.
- `plugins/laravel-arabic/skills/<skill>/scripts/`: PHP the skill tells the agent to copy. This code is tested.
- `tests/`: PHPUnit tests for every script.

## Rules for a change

1. Code shown in a skill must live in its `scripts/` folder or be checked by a test, so it stays correct.
2. For a fact about the region (an ID format, an operator prefix, a calendar rule), include a source in the pull request.
3. Arabic copy in a skill is Modern Standard Arabic and does not assume the reader's gender.
4. A new skill needs a `description` that says when to use it, in the frontmatter, and must pass `claude plugin validate --strict`.
5. Never use a real person's ID, phone number or IBAN in an example or a test.

CI runs the tests on PHP 8.2 to 8.4 and validates the plugin.
