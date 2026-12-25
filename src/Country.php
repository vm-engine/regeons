<?php

declare(strict_types=1);

namespace VmEngine\Regeons;

/** One enabled country. Region codes are dotted: the part before the last dot is the parent. */
final class Country
{
    /** @var array<string, array<mixed>> top-level code => its file */
    private array $files = [];

    public function __construct(public readonly string $code, public readonly string $name, private readonly string $path) {}

    /** @return list<string> */
    public function levels(): array
    {
        return Regeons::levels($this->code);
    }

    /** @return list<array{code: string, name: string}> the regions under $code, or the top level */
    public function children(?string $code = null): array
    {
        $nodes = $code === null ? $this->tops() : ($this->node($code)['children'] ?? []);

        return array_map(fn (array $node): array => ['code' => $node['code'], 'name' => $node['name']], $nodes);
    }

    /** @return array{code: string, name: string}|null */
    public function find(string $code): ?array
    {
        $node = $this->node($code);

        return $node === null ? null : ['code' => $node['code'], 'name' => $node['name']];
    }

    /** @return list<string> */
    public function postalCodes(string $code): array
    {
        return $this->node($code)['postal_codes'] ?? [];
    }

    /**
     * Every top-level region with its whole subtree, one file in memory at a time.
     *
     * @return iterable<array{code: string, name: string, children?: list<array<mixed>>, postal_codes?: list<string>}>
     */
    public function tree(): iterable
    {
        foreach ($this->tops() as $top) {
            yield Regeons::json($this->path."/{$top['code']}.json");
        }
    }

    /** @return list<array{code: string, name: string}> */
    private function tops(): array
    {
        return Regeons::json($this->path.'/index.json');
    }

    /** @return array{code: string, name: string, children?: list<array<mixed>>, postal_codes?: list<string>}|null */
    private function node(string $code): ?array
    {
        $parts = explode('.', $code);
        // The first part names a file, so it must be a plain region code.
        if (preg_match('/^[A-Za-z0-9-]+$/', $parts[0]) !== 1 || ! is_file($file = $this->path."/{$parts[0]}.json")) {
            return null;
        }
        $node = $this->files[$parts[0]] ??= Regeons::json($file);

        for ($depth = 2; $depth <= count($parts); $depth++) {
            $prefix = implode('.', array_slice($parts, 0, $depth));
            $node = array_find($node['children'] ?? [], fn (array $child): bool => $child['code'] === $prefix);
            if ($node === null) {
                return null;
            }
        }

        return $node;
    }
}
