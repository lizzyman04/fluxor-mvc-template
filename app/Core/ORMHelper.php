<?php

namespace App\Core;

use Cycle\ORM\ORM;
use Cycle\ORM\Select;
use Cycle\ORM\EntityManager;
use Cycle\ORM\Select\Repository;
use Cycle\Database\DatabaseManager;

class ORMHelper
{
    private static ?ORM $orm = null;
    private static ?DatabaseManager $dbManager = null;

    public static function getORM(): ORM
    {
        if (self::$orm === null) {
            self::$orm = require base_path('db/core/orm.php');
        }
        return self::$orm;
    }

    public static function getDatabaseManager(): DatabaseManager
    {
        if (self::$dbManager === null) {
            self::$dbManager = require base_path('db/core/connection.php');
        }
        return self::$dbManager;
    }

    public static function getRepository(string $entityClass): Repository
    {
        return self::getORM()->getRepository($entityClass);
    }

    public static function getManager(): EntityManager
    {
        return new EntityManager(self::getORM());
    }

    public static function select(string $entityClass): Select
    {
        return self::getRepository($entityClass)->select();
    }

    public static function findByPK(string $entityClass, $id): ?object
    {
        return self::getRepository($entityClass)->findByPK($id);
    }

    public static function findOne(string $entityClass, array $conditions): ?object
    {
        return self::getRepository($entityClass)->findOne(self::plainValues($conditions));
    }

    public static function findAll(string $entityClass): array
    {
        return self::toArray(self::getRepository($entityClass)->findAll());
    }

    public static function findOneBy(string $entityClass, string $field, $value): ?object
    {
        return self::findOne($entityClass, [$field => $value]);
    }

    public static function findAllBy(string $entityClass, string $field, $value): array
    {
        return self::toArray(
            self::getRepository($entityClass)->findAll(self::plainValues([$field => $value]))
        );
    }

    /**
     * Cycle reads an array value as operators (['like' => '%']), so request
     * data must never reach it as one. Use select() for such conditions.
     */
    private static function plainValues(array $conditions): array
    {
        foreach ($conditions as $field => $value) {
            if (!is_string($field) || is_array($value)) {
                throw new \InvalidArgumentException('Conditions must map field names to single values.');
            }
        }

        return $conditions;
    }

    private static function toArray(iterable $entities): array
    {
        return is_array($entities) ? $entities : iterator_to_array($entities, false);
    }
}
