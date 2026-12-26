<?php

declare(strict_types=1);

namespace wise\form\schema\tests\Unit;

use wise\form\schema\field\Date;
use wise\form\schema\field\Number;
use wise\form\schema\field\Radio;
use wise\form\schema\field\Select;
use wise\form\schema\field\SwitchField;
use wise\form\schema\field\Text;
use wise\form\schema\Form;
use wise\form\schema\renderer\JsonSchemaRenderer;
use wise\form\schema\tests\TestCase;

class JsonSchemaRendererTest extends TestCase
{
    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function render(Form $form, array $context = []): array
    {
        $json = (new JsonSchemaRenderer())->render($form->toArray(), $context);
        $decoded = json_decode($json, true);
        $this->assertIsArray($decoded);

        return $decoded;
    }

    public function testMapsTextFieldMetadataAndRequired(): void
    {
        $form = new Form('article');
        $form->add(Text::make('title', '标题')->required()->default('无标题')->help('标题说明'));

        $schema = $this->render($form, ['title' => '自定义标题']);

        $this->assertSame('object', $schema['type']);
        $this->assertSame('自定义标题', $schema['title']);
        $this->assertSame(['title'], $schema['required']);

        $prop = $schema['properties']['title'];
        $this->assertSame('string', $prop['type']);
        $this->assertSame('标题', $prop['title']);
        $this->assertSame('无标题', $prop['default']);
        $this->assertSame('标题说明', $prop['description']);
    }

    public function testSelectNumericKeysProduceStringEnum(): void
    {
        $form = new Form('t');
        $form->add(Select::make('status')->options(['1' => '启用', '0' => '禁用']));

        $prop = $this->render($form)['properties']['status'];

        $this->assertSame('string', $prop['type']);
        $this->assertSame(['1', '0'], $prop['enum']);
        foreach ($prop['enum'] as $value) {
            $this->assertIsString($value);
        }
    }

    public function testRadioNumericKeysProduceStringEnum(): void
    {
        $form = new Form('t');
        $form->add(Radio::make('gender')->options(['1' => '男', '2' => '女']));

        $prop = $this->render($form)['properties']['gender'];

        $this->assertSame('string', $prop['type']);
        $this->assertSame(['1', '2'], $prop['enum']);
    }

    public function testMultipleSelectEnumOnItems(): void
    {
        $form = new Form('t');
        $form->add(Select::make('tags')->multiple()->options(['1' => 'PHP', '0' => 'JS']));

        $prop = $this->render($form)['properties']['tags'];

        $this->assertSame('array', $prop['type']);
        $this->assertSame('string', $prop['items']['type']);
        $this->assertSame(['1', '0'], $prop['items']['enum']);
    }

    public function testNumberAndRangeDateMapping(): void
    {
        $form = new Form('t');
        $form->add(Number::make('qty')->min(0)->max(10)->step(1.0));
        $form->add(Date::make('period')->range());

        $schema = $this->render($form);

        $qty = $schema['properties']['qty'];
        $this->assertSame('integer', $qty['type']);
        $this->assertEquals(0, $qty['minimum']);
        $this->assertEquals(10, $qty['maximum']);

        $period = $schema['properties']['period'];
        $this->assertSame('array', $period['type']);
        $this->assertSame('string', $period['items']['type']);
        $this->assertSame('date', $period['items']['format']);
    }

    public function testDefaultFalseAndZeroAreKeptButEmptyStringOmitted(): void
    {
        $form = new Form('t');
        $form->add(SwitchField::make('enabled')->default(false));
        $form->add(Number::make('count')->default(0));
        $form->add(Text::make('empty')->default(''));

        $schema = $this->render($form);

        $this->assertFalse($schema['properties']['enabled']['default']);
        $this->assertSame(0, $schema['properties']['count']['default']);
        $this->assertArrayNotHasKey('default', $schema['properties']['empty']);
    }

    public function testInvalidUtf8FallsBackSafely(): void
    {
        $form = new Form('t');
        $form->add(Text::make('bad', "bad\xB1\x31"));

        $json = (new JsonSchemaRenderer())->render($form->toArray());
        $decoded = json_decode($json, true);

        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('bad', $decoded['properties']);
    }

    public function testRepeatersAndConditionalRulesAreNotMapped(): void
    {
        $form = new Form('t');
        $form->add(Text::make('type'));
        $form->add(Text::make('company')->requiredIf('type', '=', 'company'));
        $form->repeater('items', '明细', function (Form $f): void {
            $f->add(Text::make('sku'));
        });

        $schema = $this->render($form);

        $this->assertArrayNotHasKey('items', $schema['properties']);
        $this->assertArrayNotHasKey('conditional_rules', $schema['properties']['company']);
    }
}
