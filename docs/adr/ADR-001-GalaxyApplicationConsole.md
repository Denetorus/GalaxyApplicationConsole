# ADR-001 GalaxyApplicationConsole

Status: Accepted

Date: 2026-12-02

## Context

Runs PHP controller actions from a command line. The selected controller receives parsed arguments and options.

## Decision and guarantees

Use `App\Controller\Console` under `src/Controller/Console`. Pass `routingPrefix: ''` inside the entry configuration to use native paths such as `hello` or `tools:hello@alternate`. With default settings commands use `console:`. Run `list` or `help hello` in native mode. Help inspects controller metadata without creating controllers or services. For options use `--name=value` and `--flag`. Repeated options produce arrays. `--` ends option parsing. Actions return GResult. The entry script exits using its console code.

## Rationale

Directory conventions remove the need to register individual commands. Separating discovery from construction allows help to run without starting business services.
