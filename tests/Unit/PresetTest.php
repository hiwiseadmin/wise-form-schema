<?php

declare(strict_types=1);

namespace wise\form\schema\tests\Unit;

use wise\form\schema\exception\ErrorCode;
use wise\form\schema\exception\SchemaException;
use wise\form\schema\field\Number;
use wise\form\schema\field\Select;
use wise\form\schema\field\Text;
use wise\form\schema\Form;
use wise\form\schema\tests\TestCase;

class PresetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Form::resetPresets();
    }

    protected function tearDown(): void
    {
        Form::resetPresets();
        parent::tearDown();
    }

    public function testBuiltinPresetsAddExpectedFields(): void
    {
        $form = new Form('t');
        $form->usePreset('timestamps')
            ->usePreset('sortable')
            ->usePreset('softDelete')
            ->usePreset('userBasic');

        $fields = $form->getFields();
        foreach ([
            'create_time', 'update_time',
            'sort_order', 'status',
            'delete_time',
            'username', 'email', 'phone', 'avatar',
        ] as $name) {
            $this->assertArrayHasKey($name, $fields);
        }

        $arr = $form->toArray();
        $this->assertSame(0, $arr['fields']['sort_order']['default']);
        $this->assertSame('1', $arr['fields']['status']['default']);
        $this->assertSame(['1' => '启用', '0' => '禁用'], $arr['fields']['status']['props']['options']);
    }

    public function testUsePresetOnlyFieldsKeepsExistingFields(): void
    {
        $form = new Form('t');
        $form->add(Text::make('title', '标题'));
        $form->usePreset('userBasic', ['username', 'email']);

        $this->assertSame(['title', 'username', 'email'], array_keys($form->getFields()));
    }

    public function testUsePresetUnknownThrows(): void
    {
        $this->expectException(SchemaException::class);
        $this->expectExceptionCode(ErrorCode::INVALID_FIELD->value);

        (new Form('t'))->usePreset('not_exists');
    }

    public function testRegisterCustomPresetAndUse(): void
    {
        Form::registerPreset('productInfo', function (Form $form): void {
            $form->add(Text::make('product_code', '产品编码')->required());
            $form->add(Select::make('category', '分类')->options(['a' => 'A类', 'b' => 'B类']));
            $form->add(Number::make('price', '价格')->min(0)->step(0.01));
        });

        $form = new Form('t');
        $form->usePreset('productInfo', ['product_code', 'price']);

        $this->assertSame(['product_code', 'price'], array_keys($form->getFields()));
        $this->assertTrue($form->getFields()['product_code']->isRequired());
    }

    public function testUnregisterPreset(): void
    {
        Form::registerPreset('temp', function (Form $form): void {
            $form->add(Text::make('x'));
        });
        Form::unregisterPreset('temp');

        $this->expectException(SchemaException::class);
        (new Form('t'))->usePreset('temp');
    }

    public function testResetPresetsClearsCustomAndRestoresBuiltins(): void
    {
        Form::registerPreset('temp', function (Form $form): void {
            $form->add(Text::make('x'));
        });
        Form::resetPresets();

        try {
            (new Form('t'))->usePreset('temp');
            $this->fail('Expected unregistered preset to throw');
        } catch (SchemaException $e) {
            $this->assertSame(ErrorCode::INVALID_FIELD->value, $e->getCode());
        }

        $form = new Form('t');
        $form->usePreset('timestamps');
        $this->assertArrayHasKey('create_time', $form->getFields());
    }
}
