<?php

declare(strict_types=1);

namespace wise\form\schema\tests\Unit;

use wise\form\schema\field\Select;
use wise\form\schema\field\Text;
use wise\form\schema\Form;
use wise\form\schema\tests\TestCase;
use wise\form\schema\traits\HasFormSchema;

class HasFormSchemaFixture
{
    use HasFormSchema;

    public static function formSchema(Form $form): Form
    {
        return $form
            ->add(Text::make('title', '标题')->required())
            ->add(Select::make('status', '状态')->options(['1' => '启用', '0' => '禁用']));
    }
}

class HasFormSchemaTest extends TestCase
{
    public function testGetFormSchemaUsesClassBasenameAsFormName(): void
    {
        $schema = HasFormSchemaFixture::getFormSchema();

        $this->assertSame('HasFormSchemaFixture', $schema['form']);
        $this->assertSame(['title', 'status'], array_keys($schema['fields']));
        $this->assertTrue($schema['fields']['title']['required']);
    }

    public function testGetFormSchemaInjectsDataAsFieldDefaults(): void
    {
        $schema = HasFormSchemaFixture::getFormSchema(['title' => '旧标题', 'status' => '0']);

        $this->assertSame('旧标题', $schema['fields']['title']['default']);
        $this->assertSame('0', $schema['fields']['status']['default']);
    }

    public function testGetFormSchemaWithoutDataKeepsFieldDefaults(): void
    {
        $schema = HasFormSchemaFixture::getFormSchema();

        $this->assertSame('', $schema['fields']['title']['default']);
    }
}
