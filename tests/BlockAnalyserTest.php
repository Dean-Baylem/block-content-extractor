<?php

/**
 * Block Analyser Tests
 *
 * @package Plugin_Lab
 */

/**
 * Test case for Block_Analyser class.
 */
class BlockAnalyserTest extends WP_UnitTestCase
{

    /**
     * Instance of Block_Analyser.
     *
     * @var Block_Analyser
     */
    private $analyser;

    /**
     * Set up test fixtures before each test.
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->analyser = new Block_Analyser();
    }

    /**
     * Tear down after each test.
     */
    public function tearDown(): void
    {
        parent::tearDown();
    }

    /**
     * Test that a plain string is URL decoded.
     */
    public function test_decode_block_attribute_decodes_url_encoded_string()
    {
        $result = $this->analyser->decode_block_attribute('hello%20world');
        $this->assertSame('hello world', $result);
    }

    /**
     * Test that a JSON string is decoded to an array
     */
    public function test_decode_block_attribute_decodes_json_string()
    {
        $result = $this->analyser->decode_block_attribute('{"key":"value"}');
        $this->assertSame(['key' => 'value'], $result);
    }

    /**
     * Test that a non-string value is returned as-is
     */
    public function test_decode_block_attribute_returns_non_string_as_is()
    {
        $this->assertSame(42, $this->analyser->decode_block_attribute(42));
        $this->assertSame(true, $this->analyser->decode_block_attribute(true));
        $this->assertNull($this->analyser->decode_block_attribute(null));
    }

    /**
     * Test that an empty string is returned as-is
     */
    public function test_decode_block_attribute_returnes_empty_string_as_is()
    {
        $this->assertSame('', $this->analyser->decode_block_attribute(''));
    }

    /**
     * Test that a plain non-encoded string is returned as is
     */
    public function test_decode_block_attribute_returns_plain_string_as_is()
    {
        $this->assertSame('hello world', $this->analyser->decode_block_attribute('hello world'));
    }

    public function test_decode_block_attributes_decodes_array()
    {
        $attrs = [
            'title' => 'hello%20world',
            'data' => '{"key": "value"}',
            'number' => 42,
            'empty' => '',
        ];

        $result = $this->analyser->decode_block_attributes($attrs);

        $this->assertSame('hello world', $result['title']);
        $this->assertSame(['key' => 'value'], $result['data']);
        $this->assertSame(42, $result['number']);
        $this->assertSame('', $result['empty']);
    }

    /**
     * Test than an empty attributes array returns an empty array
     */
    public function test_decode_block_attributes_handles_empty_array()
    {
        $result = $this->analyser->decode_block_attributes([]);
        $this->assertSame([], $result);
    }

    /**
     * Test that array keys are preserved after decoding
     */
    public function test_decode_block_attributes_preserves_keys()
    {
        $attrs = [
            'my-key' => 'hello%20world',
            'another-key' => 'plain string',
        ];

        $result = $this->analyser->decode_block_attributes($attrs);

        $this->assertArrayHasKey('my-key', $result);
        $this->assertArrayHasKey('another-key', $result);
    }

    /**
     * Test that a flattened array returns with no nesting
     */
    public function test_flatten_blocks_no_nesting()
    {
        $blocks = [
            [
                'blockName'   => 'core/paragraph',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<p>Hello</p>',
                'innerContent' => [],
            ],
        ];

        $result = $this->analyser->flatten_blocks($blocks);

        $this->assertSame($blocks, $result);
    }

    /**
     * Test that a nested array is returned flattened
     */
    public function test_flatten_blocks_with_nesting()
    {
        $blocks = [
            [
                'blockName'   => 'core/group',
                'attrs'       => [],
                'innerBlocks' => [
                    [
                        'blockName'   => 'core/paragraph',
                        'attrs'       => [],
                        'innerBlocks' => [],
                        'innerHTML'   => '<p>Hello</p>',
                        'innerContent' => [],
                    ],
                    [
                        'blockName'   => 'core/heading',
                        'attrs'       => [],
                        'innerBlocks' => [],
                        'innerHTML'   => '<h2>Title</h2>',
                        'innerContent' => [],
                    ],
                ],
                'innerHTML'   => '',
                'innerContent' => [],
            ],
        ];

        $flattened = [
            [
                'blockName'   => 'core/group',
                'attrs'       => [],
                'innerBlocks' => [
                    [
                        'blockName'   => 'core/paragraph',
                        'attrs'       => [],
                        'innerBlocks' => [],
                        'innerHTML'   => '<p>Hello</p>',
                        'innerContent' => [],
                    ],
                    [
                        'blockName'   => 'core/heading',
                        'attrs'       => [],
                        'innerBlocks' => [],
                        'innerHTML'   => '<h2>Title</h2>',
                        'innerContent' => [],
                    ],
                ],
                'innerHTML'   => '',
                'innerContent' => [],
            ],
            [
                'blockName'   => 'core/paragraph',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<p>Hello</p>',
                'innerContent' => [],
            ],
            [
                'blockName'   => 'core/heading',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<h2>Title</h2>',
                'innerContent' => [],
            ],
        ];

        $result = $this->analyser->flatten_blocks($blocks);

        $this->assertSame($result, $flattened);
    }

    /**
     * Test that flattening an empty array results in empty array
     */
    public function test_flatten_blocks_empty_array()
    {
        $result = $this->analyser->flatten_blocks([]);
        $this->assertSame($result, []);
    }

    /**
     * Test that blocks without blockName arg is filtered
     */
    public function test_flatten_blocks_empty_block_name()
    {
        $blocks = [
            [
                'blockName'   => 'core/paragraph',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<p>Hello</p>',
                'innerContent' => [],
            ],
            [
                'blockName'   => '',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<p>World</p>',
                'innerContent' => [],
            ],
        ];

        $expected = [
            [
                'blockName'   => 'core/paragraph',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<p>Hello</p>',
                'innerContent' => [],
            ],
        ];

        $result = $this->analyser->flatten_blocks($blocks);
        $this->assertSame($result, $expected);
    }

    /**
     * Test that single block is correctly grouped
     */
    public function test_group_blocks_single_block()
    {
        $blocks = [
            [
                'blockName'   => 'core/paragraph',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<p>Hello</p>',
                'innerContent' => [],
            ],
        ];
        $result = $this->analyser->group_blocks($blocks);

        $this->assertArrayHasKey('core/paragraph', $result);
    }

    /**
     * Test that blocks of different names are grouped separately
     */
    public function test_group_blocks_mutiple_different_blocks()
    {
        $blocks = [
            [
                'blockName'   => 'core/paragraph',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<p>Hello</p>',
                'innerContent' => [],
            ],
            [
                'blockName'   => 'core/heading',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<h1>World</h1>',
                'innerContent' => [],
            ],
        ];
        $result = $this->analyser->group_blocks($blocks);
        $this->assertArrayHasKey('core/paragraph', $result);
        $this->assertArrayHasKey('core/heading', $result);

        $paragraph = $result['core/paragraph'];
        $heading = $result['core/heading'];
        $this->assertCount(1, $paragraph);
        $this->assertCount(1, $heading);
        $this->assertSame('core/paragraph', $paragraph[0]['blockName']);
        $this->assertSame('core/heading', $heading[0]['blockName']);
    }

    /**
     * Test that blocks with the same name end up in the same group
     */
    public function test_group_blocks_multiple_same_blocks()
    {
        $blocks = [
            [
                'blockName'   => 'core/paragraph',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<p>Hello</p>',
                'innerContent' => [],
            ],
            [
                'blockName'   => 'core/paragraph',
                'attrs'       => [],
                'innerBlocks' => [],
                'innerHTML'   => '<p>World</p>',
                'innerContent' => [],
            ]
        ];

        $result = $this->analyser->group_blocks($blocks);

        $this->assertCount(2, $result['core/paragraph']);
    }

    /**
     * Test if blocks extracted from dummy post
     */
    public function test_get_grouped_blocks_dummy() {
        $post_id = $this->factory->post->create([
            'post_title' => 'Dummy Post',
            'post_status' => 'publish',
            'post_content' => '<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>World</p><!-- /wp:paragraph -->',
        ]);

        $result = $this->analyser->get_grouped_blocks($post_id);

        $this->assertCount(2, $result['core/paragraph']);
    }

    /**
     * Test if block can be extracted from name provided
     */
    public function test_get_blocks_by_name() {
        $post_id = $this->factory->post->create([
            'post_title' => 'Dummy Post',
            'post_status' => 'publish',
            'post_content' => '<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->',
        ]);
        $result_s = $this->analyser->get_blocks_by_name('core/paragraph', $post_id);
        $result_f = $this->analyser->get_blocks_by_name('core/heading', $post_id);

        $this->assertNotEmpty($result_s);
        $this->assertArrayHasKey('blockName', $result_s[0]);
        $this->assertSame('core/paragraph', $result_s[0]['blockName']);
        $this->assertEmpty($result_f);
    }
}
