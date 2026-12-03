<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthPermission\Business\Storage;

use Generated\Shared\Transfer\CompanyUserIdentifierTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\OauthPermissionStorageKeyTransfer;
use Generated\Shared\Transfer\PermissionCollectionTransfer;
use Spryker\Shared\OauthPermission\KeyBuilder\OauthPermissionKeyBuilderInterface;
use Spryker\Zed\OauthPermission\Dependency\Client\OauthPermissionToStorageRedisClientInterface;
use Spryker\Zed\OauthPermission\Dependency\Facade\OauthPermissionToPermissionFacadeInterface;
use Spryker\Zed\OauthPermission\Dependency\Service\OauthPermissionToUtilEncodingServiceInterface;
use Spryker\Zed\OauthPermission\OauthPermissionConfig;

class CompanyUserPermissionsStorage implements CompanyUserPermissionsStorageInterface
{
    public function __construct(
        protected OauthPermissionKeyBuilderInterface $keyBuilder,
        protected OauthPermissionToStorageRedisClientInterface $storageRedisClient,
        protected OauthPermissionToPermissionFacadeInterface $permissionFacade,
        protected OauthPermissionToUtilEncodingServiceInterface $utilEncodingService,
        protected OauthPermissionConfig $permissionConfig
    ) {
    }

    public function storePermissions(
        CompanyUserIdentifierTransfer $companyUserIdentifierTransfer,
        CompanyUserTransfer $companyUserTransfer
    ): CompanyUserIdentifierTransfer {
        $permissionCollectionTransfer = $this->findCompanyUserPermissions($companyUserTransfer);
        if ($permissionCollectionTransfer === null) {
            return $companyUserIdentifierTransfer;
        }

        $key = $this->generateKey($companyUserTransfer);
        $this->storageRedisClient->set(
            $key,
            $this->utilEncodingService->encodeJson($permissionCollectionTransfer->toArray()),
            $this->permissionConfig->getStoredPermissionTTL(),
        );

        return $companyUserIdentifierTransfer;
    }

    protected function findCompanyUserPermissions(CompanyUserTransfer $companyUserTransfer): ?PermissionCollectionTransfer
    {
        if (!$companyUserTransfer->getUuid() || !$companyUserTransfer->getIdCompanyUser()) {
            return null;
        }

        return $this
            ->permissionFacade
            ->getPermissionsByIdentifier((string)$companyUserTransfer->getIdCompanyUser());
    }

    protected function generateKey(CompanyUserTransfer $companyUserTransfer): string
    {
        $oauthPermissionStorageKeyTransfer = (new OauthPermissionStorageKeyTransfer())
            ->setUuidCompanyUser($companyUserTransfer->getUuid());

        return $this->keyBuilder->generateKey($oauthPermissionStorageKeyTransfer);
    }
}
