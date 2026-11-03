<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum ActivityAction: string
{
    case DeviceRenamed = 'device.renamed';
    case DeviceTagsUpdated = 'device.tags-updated';
    case DeviceRoutesUpdated = 'device.routes-updated';
    case DeviceExpiryChanged = 'device.expiry-changed';
    case DeviceDeleted = 'device.deleted';
    case DeviceRegistered = 'device.registered';
    case DevicesTagAdded = 'devices.tag-added';
    case DevicesTagRemoved = 'devices.tag-removed';
    case DevicesExpired = 'devices.expired';
    case DevicesDeleted = 'devices.deleted';
    case RouteApproved = 'route.approved';
    case RouteRevoked = 'route.revoked';
    case RoutesApproved = 'routes.approved';
    case ExitNodeChanged = 'exit-node.changed';
    case UserCreated = 'user.created';
    case UserRenamed = 'user.renamed';
    case UserDeleted = 'user.deleted';
    case PreAuthKeyCreated = 'pre-auth-key.created';
    case PreAuthKeyExpired = 'pre-auth-key.expired';
    case PreAuthKeyDeleted = 'pre-auth-key.deleted';
    case ApiKeyCreated = 'api-key.created';
    case ApiKeyExpired = 'api-key.expired';
    case ApiKeyDeleted = 'api-key.deleted';
    case PolicySaved = 'policy.saved';
    case AuthApproved = 'auth.approved';
    case AuthRejected = 'auth.rejected';
    case IpsBackfilled = 'maintenance.ips-backfilled';
    case DemoDataSeeded = 'maintenance.demo-data-seeded';
    case MailSettingsSaved = 'mail.settings-saved';
    case MailSettingsReset = 'mail.settings-reset';
    case TestEmailSent = 'mail.test-sent';

    public function targetType(): string
    {
        return Str::before($this->value, '.');
    }

    public function label(): string
    {
        return match ($this) {
            self::DeviceRenamed => 'Renamed a device',
            self::DeviceTagsUpdated => "Changed a device's tags",
            self::DeviceRoutesUpdated => "Changed a device's routes",
            self::DeviceExpiryChanged => "Changed a device's expiry",
            self::DeviceDeleted => 'Deleted a device',
            self::DeviceRegistered => 'Registered a device',
            self::DevicesTagAdded => 'Added a tag to devices',
            self::DevicesTagRemoved => 'Removed a tag from devices',
            self::DevicesExpired => 'Logged out devices',
            self::DevicesDeleted => 'Deleted devices',
            self::RouteApproved => 'Approved a route',
            self::RouteRevoked => 'Revoked a route',
            self::RoutesApproved => 'Approved routes',
            self::ExitNodeChanged => 'Changed an exit node',
            self::UserCreated => 'Created a user',
            self::UserRenamed => 'Renamed a user',
            self::UserDeleted => 'Deleted a user',
            self::PreAuthKeyCreated => 'Created a pre-auth key',
            self::PreAuthKeyExpired => 'Expired a pre-auth key',
            self::PreAuthKeyDeleted => 'Deleted a pre-auth key',
            self::ApiKeyCreated => 'Created an API key',
            self::ApiKeyExpired => 'Expired an API key',
            self::ApiKeyDeleted => 'Deleted an API key',
            self::PolicySaved => 'Saved the policy',
            self::AuthApproved => 'Approved an auth request',
            self::AuthRejected => 'Rejected an auth request',
            self::IpsBackfilled => 'Ran an IP backfill',
            self::DemoDataSeeded => 'Added demo data',
            self::MailSettingsSaved => 'Changed the mail settings',
            self::MailSettingsReset => 'Reset the mail settings',
            self::TestEmailSent => 'Sent a test email',
        };
    }
}
