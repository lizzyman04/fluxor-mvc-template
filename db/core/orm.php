<?php

/**
 * Cycle ORM Factory
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/connection.php';

use Composer\InstalledVersions;
use Cycle\ORM;
use Cycle\Schema;
use Cycle\Database;
use Cycle\Annotated;
use Spiral\Tokenizer;

class ORMFactory
{
    private static ?ORM\ORMInterface $instance = null;

    public static function getORM(): ORM\ORMInterface
    {
        if (self::$instance === null) {
            $database = require __DIR__ . '/connection.php';
            self::$instance = self::initializeORM($database);
        }

        return self::$instance;
    }

    private static function initializeORM(Database\DatabaseManager $dbal): ORM\ORMInterface
    {
        return new ORM\ORM(
            new ORM\Factory($dbal),
            new ORM\Schema(self::cachedSchema($dbal))
        );
    }

    /**
     * Compiling the schema costs tens of milliseconds, so it is kept in
     * storage/cache under a key that changes with the models, the database
     * driver and the ORM version. Editing a model needs no manual clearing.
     */
    private static function cachedSchema(Database\DatabaseManager $dbal): array
    {
        $key = [env('DB_CONNECTION', 'mysql'), InstalledVersions::getReference('cycle/orm')];
        $models = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(base_path('src/Models'), FilesystemIterator::SKIP_DOTS)
        );
        foreach ($models as $model) {
            $key[] = $model->getPathname() . '|' . $model->getMTime() . '|' . $model->getSize();
        }
        sort($key);
        $file = base_path('storage/cache/orm_schema_' . hash('sha256', implode("\n", $key)) . '.php');

        if (is_file($file) && is_array($schema = @include $file)) {
            return $schema;
        }

        $schema = self::compileSchema($dbal);

        if (!is_dir(dirname($file))) {
            @mkdir(dirname($file), 0775, true);
        }
        $temporary = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($temporary, '<?php return ' . var_export($schema, true) . ';') !== false) {
            array_map('unlink', glob(dirname($file) . '/orm_schema_*.php') ?: []);
            rename($temporary, $file);
        }

        return $schema;
    }

    private static function compileSchema(Database\DatabaseManager $dbal): array
    {
        $classLocator = (new Tokenizer\Tokenizer(new Tokenizer\Config\TokenizerConfig([
            'directories' => [base_path('src/Models')],
        ])))->classLocator();

        return (new Schema\Compiler())->compile(new Schema\Registry($dbal), [
            new Schema\Generator\ResetTables(),
            new Annotated\Embeddings(new Annotated\Locator\TokenizerEmbeddingLocator($classLocator)),
            new Annotated\Entities(new Annotated\Locator\TokenizerEntityLocator($classLocator)),
            new Annotated\TableInheritance(),
            new Annotated\MergeColumns(),
            new Schema\Generator\GenerateRelations(),
            new Schema\Generator\GenerateModifiers(),
            new Schema\Generator\ValidateEntities(),
            new Schema\Generator\RenderTables(),
            new Schema\Generator\RenderRelations(),
            new Schema\Generator\RenderModifiers(),
            new Annotated\MergeIndexes(),
            new Schema\Generator\GenerateTypecast(),
        ]);
    }
}

return ORMFactory::getORM();
