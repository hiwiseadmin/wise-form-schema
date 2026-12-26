<?php

declare(strict_types=1);

namespace wise\form\schema\tests\Unit;

use wise\form\schema\Dependency;
use wise\form\schema\exception\ErrorCode;
use wise\form\schema\exception\SchemaException;
use wise\form\schema\field\Date;
use wise\form\schema\field\Number;
use wise\form\schema\field\Select;
use wise\form\schema\field\Text;
use wise\form\schema\Form;
use wise\form\schema\tests\TestCase;

class FormFromArrayTest extends TestCase
{
    public function testRoundTripPreservesFieldsGroupsRepeatersAndDependencies(): void
    {
        $form = new Form('article');
        $form->group('basic', '基本信息', 'icon-user', false, function (Form $f): void {
            $f->add(Text::make('title', '标题')->required()->placeholder('请输入')->rules('max:100'));
        });
        $form->add(Select::make('status', '状态')->options(['1' => '启用', '0' => '禁用'])->multiple()->default(['1']));
        $form->add(Date::make('period', '周期')->range(['2025-01-01', '2025-12-31']));
        $form->add(Text::make('company_name', '企业名称')->requiredIf('type', '=', 'company')->dependency(new Dependency('type', '=', 'company')));
        $form->repeater('items', '明细', function (Form $f): void {
            $f->add(Text::make('sku', 'SKU')->required());
            $f->add(Number::make('qty', '数量')->min(1)->default(1));
        });

        $schema = $form->toArray();
        $restored = Form::fromArray($schema);

        $this->assertSame($schema, $restored->toArray());
    }

    public function testFromArrayRestoresRangeDefault(): void
    {
        $schema = [
            'form' => 't',
            'fields' => [
                'period' => [
                    'name' => 'period',
                    'type' => 'date',
                    'default' => ['2025-01-01', '2025-12-31'],
                    'props' => ['range' => true, 'format' => 'Y-m-d'],
                ],
            ],
            'groups' => [],
            'repeaters' => [],
        ];

        $field = Form::fromArray($schema)->toArray()['fields']['period'];

        $this->assertTrue($field['props']['range']);
        $this->assertSame(['2025-01-01', '2025-12-31'], $field['default']);
    }

    public function testFromArrayThrowsForUnknownFieldType(): void
    {
        $this->expectException(SchemaException::class);
        $this->expectExceptionCode(ErrorCode::UNKNOWN_TYPE->value);

        Form::fromArray([
            'form' => 't',
            'fields' => ['x' => ['name' => 'x', 'type' => 'unknown_type']],
        ]);
    }

    public function testFromArrayHandlesEmptySchema(): void
    {
        $form = Form::fromArray([]);

        $this->assertSame('', $form->getName());
        $this->assertSame([], $form->getFields());
        $this->assertSame([], $form->getGroups());
        $this->assertSame([], $form->getRepeaters());
    }

    public function testFromArrayPreservesRenderableFalse(): void
    {
        $form = Form::fromArray([
            'form' => 't',
            'fields' => [
                'source' => ['name' => 'source', 'type' => 'text', 'renderable' => false],
            ],
        ]);

        $arr = $form->toArray();
        $this->assertFalse($arr['fields']['source']['renderable']);
        $this->assertFalse($form->getFields()['source']->isRenderable());
    }
}
