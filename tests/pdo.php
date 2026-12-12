<?php

require __DIR__.'/smoke.php';
require dirname(__DIR__).'/abstractPdo.php';
require dirname(__DIR__).'/base.php';

class FixtureConnection extends \database\base
{
    public function __construct(PDO $connection)
    {
        $this->dh = $connection;
    }
}

class FixtureUser extends \database\models
{
    public static $connection;

    public function __construct()
    {
        $this->dbh = new FixtureConnection(self::$connection);
    }

    public function GetTable()
    {
        return 'keenly_test_users';
    }
}

function checkQueries(PDO $pdo)
{
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    FixtureUser::resetFixture();
    FixtureUser::$connection = $pdo;
    $pdo->exec('CREATE TEMPORARY TABLE keenly_test_users (id INTEGER PRIMARY KEY, name VARCHAR(100), total INTEGER, where_0 INTEGER)');
    $user = new FixtureUser();
    $name = "O'Reilly\\books_100%!";
    $user->Add(['id' => 1, 'name' => $name, 'total' => 3]);
    $user->Add(['id' => 2, 'name' => 'Other', 'total' => 9]);

    assertSame(1, FixtureUser::UpdateCounter(['total' => 2], ['name' => $name]), 'Counter row count');
    assertSame(5, (int) FixtureUser::find()->where(['id' => 1])->one()['total'], 'Counter arithmetic');
    $query = FixtureUser::find(['id', 'name'])->pwhere('>=', ['id' => 1])->pwhere('<', ['id' => 2]);
    assertSame(1, $query->Count(), 'Two comparisons on one field');
    assertSame($name, $query->orderBy('id DESC')->limit(1)->one()['name'], 'Prepared pagination');
    assertSame(2, count(FixtureUser::find()->orderBy('id')->all()), 'Next query has no stale filters');
    assertSame(true, FixtureUser::find()->likeWhere('name', 'books_100%!')->inWhere('name', [$name])->exist(), 'LIKE and IN');
    assertSame(false, FixtureUser::find()->inWhere('id', [])->exist(), 'Empty IN');
    assertSame(true, $user->Update(['name' => 'New', 'where_0' => 10], ['name' => $name]), 'Bound SET and WHERE');
    assertSame(10, (int) FixtureUser::find()->where(['name' => 'New'])->one()['where_0'], 'Distinct placeholders');
    assertSame(1, $user->Update(['name' => $name], ['id' => 1], false), 'Row count update');
    assertSame(1, $user->Delete(['name' => $name]), 'Delete matched row');
    assertSame(9, (int) FixtureUser::find()->one()['total'], 'Other row unchanged');

    foreach ([
        function () { FixtureUser::find()->orderBy('name invalid'); },
        function () { FixtureUser::find()->limit(-1); },
        function () { FixtureUser::find()->pwhere('invalid', ['id' => 1]); },
        function () { FixtureUser::find()->pwhere('=', ['id' => 1], 'invalid'); },
        function () { FixtureUser::UpdateCounter(['total' => 'text'], ['id' => 2]); },
        function () use ($user) { $user->Delete([]); },
    ] as $invalid) {
        try {
            $invalid();
            fail('Invalid input accepted.');
        } catch (InvalidArgumentException $expected) {
        }
    }
}

checkQueries(new PDO('sqlite::memory:'));
echo "PDO SQLite tests passed.\n";
