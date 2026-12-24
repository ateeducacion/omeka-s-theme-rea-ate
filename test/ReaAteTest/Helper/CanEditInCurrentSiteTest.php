<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\CanEditInCurrentSite;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;

class CanEditInCurrentSiteTest extends TestCase
{
    /** @var int */
    private $reads = 0;

    /** @param array<int, string>|null $siteRoles Site role by user id; null makes the API fail. */
    private function helper(?object $identity, ?array $siteRoles): CanEditInCurrentSite
    {
        $permissions = [];
        foreach ($siteRoles ?? [] as $userId => $role) {
            $user = new class($userId) {
                public function __construct(private int $id)
                {
                }
                public function id(): int
                {
                    return $this->id;
                }
            };
            $permissions[] = new class($user, $role) {
                public function __construct(private object $user, private string $role)
                {
                }
                public function user(): object
                {
                    return $this->user;
                }
                public function role(): string
                {
                    return $this->role;
                }
            };
        }
        $site = new class($permissions) {
            public function __construct(private array $permissions)
            {
            }
            public function id(): int
            {
                return 1;
            }
            public function sitePermissions(): array
            {
                return $this->permissions;
            }
        };
        $api = new class($site, $siteRoles === null, $this->reads) {
            public function __construct(private object $site, private bool $fails, private int &$reads)
            {
            }
            public function read(): self
            {
                $this->reads++;
                if ($this->fails) {
                    throw new \RuntimeException('Permission denied');
                }
                return $this;
            }
            public function getContent(): object
            {
                return $this->site;
            }
        };

        return (new CanEditInCurrentSite())->setView(new Renderer([
            'identity' => static fn () => $identity,
            'currentSite' => static fn () => $site,
            'api' => static fn () => $api,
        ]));
    }

    private function user(int $id, string $role): object
    {
        return new class($id, $role) {
            public function __construct(private int $id, private string $role)
            {
            }
            public function getId(): int
            {
                return $this->id;
            }
            public function getRole(): string
            {
                return $this->role;
            }
        };
    }

    public static function roles(): array
    {
        return [
            'global admin without a site role' => ['global_admin', [], true],
            'site administrator' => ['author', [7 => 'admin'], true],
            'site editor' => ['researcher', [7 => 'editor'], true],
            'site viewer' => ['editor', [7 => 'viewer'], false],
            'global editor without a site role' => ['editor', [], false],
            'role that belongs to another user' => ['editor', [8 => 'admin'], false],
            'the API fails' => ['editor', null, false],
        ];
    }

    #[DataProvider('roles')]
    public function testSiteRoleDecides(string $globalRole, ?array $siteRoles, bool $expected): void
    {
        $this->assertSame($expected, $this->helper($this->user(7, $globalRole), $siteRoles)());
    }

    public function testAnonymousVisitorCannotEdit(): void
    {
        $this->assertFalse($this->helper(null, [7 => 'admin'])());
        $this->assertSame(0, $this->reads);
    }

    public function testTheSiteIsReadOncePerUser(): void
    {
        $helper = $this->helper($this->user(7, 'author'), [7 => 'editor']);
        $this->assertTrue($helper());
        $this->assertTrue($helper());
        $this->assertFalse($helper($this->user(9, 'author')));
        $this->assertSame(2, $this->reads);
    }
}
