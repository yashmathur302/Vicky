<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // NOT NULL still accepts an empty text (''), so the CHECK rules refuse blank values.
    // user_role needs no CHECK: its foreign key only accepts a name from the roles table.
    public function up(): void
    {
        if (! $this->isMysql()) {
            return;
        }

        DB::statement("
            ALTER TABLE users
                MODIFY email_hash VARCHAR(64) NOT NULL,
                ADD CONSTRAINT users_name_not_blank CHECK (TRIM(name) <> ''),
                ADD CONSTRAINT users_username_not_blank CHECK (TRIM(username) <> ''),
                ADD CONSTRAINT users_email_not_blank CHECK (TRIM(email) <> ''),
                ADD CONSTRAINT users_email_hash_valid CHECK (CHAR_LENGTH(email_hash) = 64),
                ADD CONSTRAINT users_password_bcrypt CHECK (password LIKE '\$2y\$%' AND CHAR_LENGTH(password) = 60)
        ");

        $this->changeUserRole('NOT NULL');
    }

    public function down(): void
    {
        if (! $this->isMysql()) {
            return;
        }

        DB::statement('
            ALTER TABLE users
                DROP CONSTRAINT users_name_not_blank,
                DROP CONSTRAINT users_username_not_blank,
                DROP CONSTRAINT users_email_not_blank,
                DROP CONSTRAINT users_email_hash_valid,
                DROP CONSTRAINT users_password_bcrypt,
                MODIFY email_hash VARCHAR(64) NULL
        ');

        $this->changeUserRole('NULL');
    }

    // MySQL can refuse to change a column while its foreign key is attached (error 1832), so the key
    // is removed and added back. The column copies the type of roles.name, both must match.
    private function changeUserRole(string $null): void
    {
        $role = DB::selectOne("
            SELECT COLUMN_TYPE AS type, CHARACTER_SET_NAME AS charset, COLLATION_NAME AS collation
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'roles' AND COLUMN_NAME = 'name'
        ");

        DB::statement('ALTER TABLE users DROP FOREIGN KEY users_user_role_foreign');
        DB::statement("ALTER TABLE users MODIFY user_role {$role->type} CHARACTER SET {$role->charset} COLLATE {$role->collation} {$null}");
        DB::statement('
            ALTER TABLE users ADD CONSTRAINT users_user_role_foreign FOREIGN KEY (user_role)
            REFERENCES roles (name) ON UPDATE CASCADE ON DELETE RESTRICT
        ');
    }

    private function isMysql(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }
};
