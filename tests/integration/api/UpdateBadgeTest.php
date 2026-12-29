<?php

/*
 * This file is part of fof/badges
 *
 * Copyright (c) 2026 FriendsOfFlarum.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace FoF\Badges\Tests\integration\api;

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

class UpdateBadgeTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-badges');

        $this->prepareDatabase([
            'fof_badge_cat' => [
                ['id' => 100, 'name' => 'Achievement', 'slug' => 'achievement', 'description' => null, 'is_enabled' => true, 'order' => 0],
            ],
            'fof_badges' => [
                ['id' => 100, 'name' => 'Test Badge', 'slug' => 'test-badge', 'description' => 'A test badge', 'icon' => 'fas fa-star', 'icon_color' => '#ffffff', 'background_color' => '#667eea', 'category_id' => 100, 'is_active' => true, 'is_visible' => true, 'order' => 0, 'trigger_config' => null, 'actions' => null],
            ],
            User::class => [
                $this->normalUser(),
            ],
            'group_permission' => [
                ['group_id' => 1, 'permission' => 'badges.moderate'],
            ],
        ]);
    }

    #[Test]
    public function guest_cannot_update_badge(): void
    {
        $response = $this->send(
            $this->request('PATCH', '/api/badges/100', [
                'json' => [
                    'data' => [
                        'type' => 'badges',
                        'id' => '100',
                        'attributes' => [
                            'name' => 'Updated Badge',
                        ],
                    ],
                ],
            ])
        );

        $this->assertContains($response->getStatusCode(), [400, 401]);
    }

    #[Test]
    public function normal_user_cannot_update_badge(): void
    {
        $response = $this->send(
            $this->request('PATCH', '/api/badges/100', [
                'authenticatedAs' => 2,
                'json' => [
                    'data' => [
                        'type' => 'badges',
                        'id' => '100',
                        'attributes' => [
                            'name' => 'Updated Badge',
                        ],
                    ],
                ],
            ])
        );

        $this->assertEquals(403, $response->getStatusCode());
    }

    #[Test]
    public function gradient_updates_preserve_order_and_allow_switching_back_to_solid(): void
    {
        foreach (['H', 'V'] as $direction) {
            $value = $direction.'|#ABCDEF';
            foreach (['#334455', '#556677', '#123456'] as $stop) {
                $value .= '|'.$stop;
                $this->assertSame($value, $this->updateBackground($value));
            }
        }

        $this->assertSame('#AABBCC', $this->updateBackground('#abc'));
    }

    #[Test]
    public function gradient_limits_and_badge_permissions_are_enforced(): void
    {
        foreach (['H|#112233', 'V|#123|#456', 'X|#112233|#445566', 'url(https://example.invalid)',
            'H|#000000|#000001|#000002|#000003|#000004', "V|#112233|#445566\n"] as $value) {
            $this->updateBackground($value, 422);
        }
        $this->updateBackground('H|#112233|#445566', 403, 2);
    }

    private function updateBackground(string $color, int $expected = 200, int $actor = 1): ?string
    {
        $response = $this->send($this->request('PATCH', '/api/badges/100', [
            'authenticatedAs' => $actor,
            'json' => ['data' => [
                'type' => 'badges',
                'id' => '100',
                'attributes' => ['backgroundColor' => $color],
            ]],
        ]));

        $this->assertSame($expected, $response->getStatusCode(), $color);

        return json_decode((string) $response->getBody(), true)['data']['attributes']['backgroundColor'] ?? null;
    }

    #[Test]
    public function admin_can_update_badge_name(): void
    {
        $response = $this->send(
            $this->request('PATCH', '/api/badges/100', [
                'authenticatedAs' => 1,
                'json' => [
                    'data' => [
                        'type' => 'badges',
                        'id' => '100',
                        'attributes' => [
                            'name' => 'Updated Badge Name',
                        ],
                    ],
                ],
            ])
        );

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);

        $this->assertEquals('Updated Badge Name', $body['data']['attributes']['name']);
    }

    #[Test]
    public function admin_can_update_badge_visibility(): void
    {
        $response = $this->send(
            $this->request('PATCH', '/api/badges/100', [
                'authenticatedAs' => 1,
                'json' => [
                    'data' => [
                        'type' => 'badges',
                        'id' => '100',
                        'attributes' => [
                            'isVisible' => false,
                        ],
                    ],
                ],
            ])
        );

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);

        $this->assertFalse($body['data']['attributes']['isVisible']);
    }

    #[Test]
    public function admin_can_update_badge_trigger_config(): void
    {
        $triggerConfig = [
            'conditions' => [
                ['metric' => 'post_count', 'operator' => '>=', 'value' => 50],
            ],
            'logic' => 'AND',
        ];

        $response = $this->send(
            $this->request('PATCH', '/api/badges/100', [
                'authenticatedAs' => 1,
                'json' => [
                    'data' => [
                        'type' => 'badges',
                        'id' => '100',
                        'attributes' => [
                            'triggerConfig' => $triggerConfig,
                        ],
                    ],
                ],
            ])
        );

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);

        $this->assertNotNull($body['data']['attributes']['triggerConfig']);
        $this->assertCount(1, $body['data']['attributes']['triggerConfig']['conditions']);
        $this->assertEquals('post_count', $body['data']['attributes']['triggerConfig']['conditions'][0]['metric']);
    }

    #[Test]
    public function update_with_invalid_name_fails(): void
    {
        $response = $this->send(
            $this->request('PATCH', '/api/badges/100', [
                'authenticatedAs' => 1,
                'json' => [
                    'data' => [
                        'type' => 'badges',
                        'id' => '100',
                        'attributes' => [
                            'name' => '',
                        ],
                    ],
                ],
            ])
        );

        $this->assertEquals(422, $response->getStatusCode());
    }
}
