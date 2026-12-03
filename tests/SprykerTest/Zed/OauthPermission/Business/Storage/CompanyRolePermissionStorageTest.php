<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\OauthPermission\Business\Storage;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CompanyUserResponseTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\OauthPermissionStorageKeyTransfer;
use Generated\Shared\Transfer\PermissionCollectionTransfer;
use Generated\Shared\Transfer\PermissionTransfer;
use Spryker\Shared\OauthPermission\KeyBuilder\OauthPermissionKeyBuilder;
use Spryker\Shared\PermissionExtension\Dependency\Plugin\PermissionPluginInterface;
use Spryker\Zed\OauthPermission\Business\OauthPermissionBusinessFactory;
use Spryker\Zed\OauthPermission\Communication\Plugin\CompanyRole\OauthPermissionUpdateCompanyRolePostSavePlugin;
use Spryker\Zed\OauthPermission\Communication\Plugin\CompanyUser\OauthPermissionCompanyUserPostUpdatePlugin;
use Spryker\Zed\OauthPermission\Dependency\Client\OauthPermissionToStorageRedisClientInterface;
use Spryker\Zed\OauthPermission\OauthPermissionDependencyProvider;
use Spryker\Zed\PermissionExtension\Dependency\Plugin\PermissionStoragePluginInterface;
use SprykerTest\Zed\OauthPermission\OauthPermissionBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group OauthPermission
 * @group Business
 * @group Storage
 * @group CompanyRolePermissionStorageTest
 * Add your own group annotations below this line
 */
class CompanyRolePermissionStorageTest extends Unit
{
    protected const string PERMISSION_PLUGIN_KEY = 'TestStoredPermissionPlugin';

    protected const string KEY_PERMISSIONS = 'permissions';

    protected const string KEY_PERMISSION_KEY = 'key';

    protected OauthPermissionBusinessTester $tester;

    public function testCompanyRolePostSavePluginStoresPermissionsUnderUuidKey(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserWithPermissions($this->createPermissionPluginStub());
        $this->tester->preparePermissionStorageDependency($this->createPermissionStoragePluginStub($companyUserTransfer->getIdCompanyUserOrFail()));
        $storedValues = $this->setStorageRedisClientStub();

        // Act
        $this->createCompanyRolePostSavePlugin()->postSave($this->createCompanyRoleTransfer($companyUserTransfer));

        // Assert
        $this->assertSame([static::PERMISSION_PLUGIN_KEY], $this->getStoredPermissionKeys($storedValues, $companyUserTransfer->getUuidOrFail()));
    }

    public function testCompanyUserPostUpdatePluginStoresPermissionsUnderUuidKey(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserWithPermissions($this->createPermissionPluginStub());
        $this->tester->preparePermissionStorageDependency($this->createPermissionStoragePluginStub($companyUserTransfer->getIdCompanyUserOrFail()));
        $storedValues = $this->setStorageRedisClientStub();

        // Act
        $this->createCompanyUserPostUpdatePlugin()->postUpdate((new CompanyUserResponseTransfer())->setCompanyUser($companyUserTransfer));

        // Assert
        $this->assertSame([static::PERMISSION_PLUGIN_KEY], $this->getStoredPermissionKeys($storedValues, $companyUserTransfer->getUuidOrFail()));
    }

    public function testCompanyRolePostSavePluginStoresNothingForCompanyUserWithoutUuid(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserWithPermissions($this->createPermissionPluginStub())->setUuid(null);
        $this->tester->preparePermissionStorageDependency($this->createPermissionStoragePluginStub($companyUserTransfer->getIdCompanyUserOrFail()));
        $storedValues = $this->setStorageRedisClientStub();

        // Act
        $this->createCompanyRolePostSavePlugin()->postSave($this->createCompanyRoleTransfer($companyUserTransfer));

        // Assert
        $this->assertCount(0, $storedValues);
    }

    public function testCompanyRolePostSavePluginKeepsPermissionsOfPreviousCompanyUsersWhenCompanyUserWithoutUuidFollows(): void
    {
        // Arrange
        $firstCompanyUserTransfer = $this->tester->haveCompanyUserWithPermissions($this->createPermissionPluginStub());
        $secondCompanyUserTransfer = $this->tester->haveCompanyUserWithPermissions($this->createPermissionPluginStub());
        $companyUserWithoutUuidTransfer = $this->tester->haveCompanyUserWithPermissions($this->createPermissionPluginStub())->setUuid(null);
        $this->tester->preparePermissionStorageDependency($this->createPermissionStoragePluginStub(
            $firstCompanyUserTransfer->getIdCompanyUserOrFail(),
            $secondCompanyUserTransfer->getIdCompanyUserOrFail(),
            $companyUserWithoutUuidTransfer->getIdCompanyUserOrFail(),
        ));
        $storedValues = $this->setStorageRedisClientStub();

        // Act
        $this->createCompanyRolePostSavePlugin()->postSave(
            $this->createCompanyRoleTransfer($firstCompanyUserTransfer, $secondCompanyUserTransfer, $companyUserWithoutUuidTransfer),
        );

        // Assert
        $this->assertCount(2, $storedValues);
        $this->assertSame([static::PERMISSION_PLUGIN_KEY], $this->getStoredPermissionKeys($storedValues, $firstCompanyUserTransfer->getUuidOrFail()));
        $this->assertSame([static::PERMISSION_PLUGIN_KEY], $this->getStoredPermissionKeys($storedValues, $secondCompanyUserTransfer->getUuidOrFail()));
    }

    protected function createCompanyRolePostSavePlugin(): OauthPermissionUpdateCompanyRolePostSavePlugin
    {
        $plugin = new OauthPermissionUpdateCompanyRolePostSavePlugin();
        $plugin->setBusinessFactory($this->tester->getFactory());

        return $plugin;
    }

    protected function createCompanyUserPostUpdatePlugin(): OauthPermissionCompanyUserPostUpdatePlugin
    {
        $plugin = new OauthPermissionCompanyUserPostUpdatePlugin();
        $plugin->setBusinessFactory($this->tester->getFactory());

        return $plugin;
    }

    protected function createCompanyRoleTransfer(CompanyUserTransfer ...$companyUserTransfers): CompanyRoleTransfer
    {
        $companyUserCollectionTransfer = new CompanyUserCollectionTransfer();
        foreach ($companyUserTransfers as $companyUserTransfer) {
            $companyUserCollectionTransfer->addCompanyUser($companyUserTransfer);
        }

        return (new CompanyRoleTransfer())->setCompanyUserCollection($companyUserCollectionTransfer);
    }

    /**
     * @return \ArrayObject<string, string>
     */
    protected function setStorageRedisClientStub(): ArrayObject
    {
        $storedValues = new ArrayObject();
        $storageRedisClientStub = $this->createMock(OauthPermissionToStorageRedisClientInterface::class);
        $storageRedisClientStub->method('setMulti')->willReturnCallback(function (array $items) use ($storedValues): void {
            foreach ($items as $key => $value) {
                $storedValues[$key] = $value;
            }
        });

        $this->tester->setDependency(OauthPermissionDependencyProvider::CLIENT_STORAGE_REDIS, $storageRedisClientStub, OauthPermissionBusinessFactory::class);

        return $storedValues;
    }

    /**
     * @param \ArrayObject<string, string> $storedValues
     *
     * @return list<string>
     */
    protected function getStoredPermissionKeys(ArrayObject $storedValues, string $companyUserUuid): array
    {
        $key = (new OauthPermissionKeyBuilder())->generateKey(
            (new OauthPermissionStorageKeyTransfer())->setUuidCompanyUser($companyUserUuid),
        );
        $this->assertArrayHasKey($key, $storedValues->getArrayCopy());

        $permissionCollection = json_decode((string)$storedValues[$key], true);

        return array_column($permissionCollection[static::KEY_PERMISSIONS], static::KEY_PERMISSION_KEY);
    }

    protected function createPermissionStoragePluginStub(int ...$idCompanyUsers): PermissionStoragePluginInterface
    {
        $permissionStoragePluginStub = $this->createMock(PermissionStoragePluginInterface::class);
        $permissionStoragePluginStub->method('getPermissionCollection')->willReturnCallback(
            function (string|int $identifier) use ($idCompanyUsers): PermissionCollectionTransfer {
                $permissionCollectionTransfer = new PermissionCollectionTransfer();
                if (!in_array((int)$identifier, $idCompanyUsers, true)) {
                    return $permissionCollectionTransfer;
                }

                return $permissionCollectionTransfer->addPermission((new PermissionTransfer())->setKey(static::PERMISSION_PLUGIN_KEY));
            },
        );

        return $permissionStoragePluginStub;
    }

    protected function createPermissionPluginStub(): PermissionPluginInterface
    {
        $permissionPluginStub = $this->createMock(PermissionPluginInterface::class);
        $permissionPluginStub->method('getKey')->willReturn(static::PERMISSION_PLUGIN_KEY);

        return $permissionPluginStub;
    }
}
