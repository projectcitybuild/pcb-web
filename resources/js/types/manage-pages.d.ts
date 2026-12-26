declare global {
    interface AdminManagePageProps {
        'manage/Accounts/AccountShow': App.Http.Data.Admin.Manage.Accounts.AdminAccountPageData
        'manage/Accounts/AccountDeletionArchive': App.Http.Data.Admin.Manage.Accounts.AdminAccountDeletionArchivePageData
        'manage/Accounts/AccountList': AdminListSort & {
            accounts?: AdminPaginator<App.Http.Data.Admin.Manage.Accounts.AdminAccountData>
        }
        'manage/Accounts/AccountEdit': App.Http.Data.Admin.Manage.Accounts.AdminAccountPageData
        'manage/Accounts/AccountCreate': {}
        'manage/Accounts/AccountPlayerSelect': App.Http.Data.Admin.Manage.Accounts.AdminAccountPlayerSelectPageData
        'manage/Accounts/AccountRoleSelect': App.Http.Data.Admin.Manage.Accounts.AdminAccountRoleSelectPageData
        'manage/Accounts/AccountBadgeSelect': App.Http.Data.Admin.Manage.Accounts.AdminAccountBadgeSelectPageData
        'manage/Badges/BadgeList': AdminListSort & {
            badges?: AdminPaginator<App.Http.Data.Admin.Manage.Accounts.AdminAccountBadgeData>
        }
        'manage/Badges/BadgeCreate': {}
        'manage/Badges/BadgeEdit': App.Http.Data.Admin.Manage.Badges.AdminBadgeEditPageData
        'manage/Badges/BadgeAccountList': AdminListSort & {
            accounts?: AdminPaginator<App.Http.Data.Admin.Manage.Accounts.AdminAccountData>
            badge: App.Http.Data.Admin.Manage.Accounts.AdminAccountBadgeData
        }
        'manage/Trophies/TrophyList': AdminListSort & {
            trophies?: AdminPaginator<App.Http.Data.Admin.Manage.Trophies.AdminTrophyData>
            event: App.Http.Data.Admin.Manage.Events.AdminEventOptionData | null
        }
        'manage/Trophies/TrophyCreate': App.Http.Data.Admin.Manage.Trophies.AdminTrophyCreatePageData
        'manage/Trophies/TrophyEdit': App.Http.Data.Admin.Manage.Trophies.AdminTrophyEditPageData
        'manage/Milestones/MilestoneList': AdminListSort & {
            milestones?: AdminPaginator<App.Http.Data.Admin.Manage.Milestones.AdminMilestoneData>
        }
        'manage/Milestones/MilestoneCreate': App.Http.Data.Admin.Manage.Milestones.AdminMilestoneCreatePageData
        'manage/Milestones/MilestoneEdit': App.Http.Data.Admin.Manage.Milestones.AdminMilestoneEditPageData
        'manage/Events/EventList': AdminListSort & {
            events?: AdminPaginator<App.Http.Data.Admin.Manage.Events.AdminEventData>
        }
        'manage/Events/EventCreate': {}
        'manage/Events/EventEdit': App.Http.Data.Admin.Manage.Events.AdminEventEditPageData
        'manage/Homes/HomeList': AdminListSort & {
            homes?: AdminPaginator<App.Http.Data.Admin.Manage.Homes.AdminHomeData>
        }
        'manage/Homes/HomeCreate': App.Http.Data.Admin.Manage.Homes.AdminHomeCreatePageData
        'manage/Homes/HomeEdit': App.Http.Data.Admin.Manage.Homes.AdminHomeEditPageData
        'manage/Warps/WarpList': AdminListSort & {
            warps?: AdminPaginator<App.Http.Data.Admin.Manage.Minecraft.AdminWarpData>
        }
        'manage/Warps/WarpCreate': App.Http.Data.Admin.Manage.Minecraft.AdminWarpCreatePageData
        'manage/Warps/WarpEdit': App.Http.Data.Admin.Manage.Minecraft.AdminWarpEditPageData
        'manage/Worlds/WorldList': AdminListSort & {
            worlds?: AdminPaginator<App.Http.Data.Admin.Manage.Minecraft.MinecraftWorldData>
        }
        'manage/Worlds/WorldCreate': {}
        'manage/Worlds/WorldEdit': App.Http.Data.Admin.Manage.Minecraft.AdminWorldEditPageData
        'manage/Servers/ServerList': App.Http.Data.Admin.Manage.Servers.AdminServerListPageData
        'manage/Servers/ServerCreate': {}
        'manage/Servers/ServerEdit': App.Http.Data.Admin.Manage.Servers.AdminServerEditPageData
        'manage/ServerTokens/ServerTokenList': App.Http.Data.Admin.Manage.Servers.AdminServerTokenListPageData
        'manage/ServerTokens/ServerTokenCreate': App.Http.Data.Admin.Manage.Servers.AdminServerTokenCreatePageData
        'manage/ServerTokens/ServerTokenEdit': App.Http.Data.Admin.Manage.Servers.AdminServerTokenEditPageData
        'manage/PlayerBans/PlayerBanList': AdminListSort & {
            bans?: AdminPaginator<App.Http.Data.Admin.Manage.Bans.AdminGamePlayerBanData>
        }
        'manage/PlayerBans/PlayerBanCreate': {}
        'manage/PlayerBans/PlayerBanEdit': App.Http.Data.Admin.Manage.Bans.AdminPlayerBanEditPageData
        'manage/IPBans/IPBanList': AdminListSort & {
            bans?: AdminPaginator<App.Http.Data.Admin.Manage.Bans.AdminGameIPBanData>
        }
        'manage/IPBans/IPBanCreate': {}
        'manage/IPBans/IPBanEdit': App.Http.Data.Admin.Manage.Bans.AdminIPBanEditPageData
        'manage/Warnings/WarningList': AdminListSort & {
            warnings?: AdminPaginator<App.Http.Data.Admin.Manage.Warnings.AdminPlayerWarningData>
        }
        'manage/Warnings/WarningCreate': {}
        'manage/Warnings/WarningEdit': App.Http.Data.Admin.Manage.Warnings.AdminWarningEditPageData
        'manage/Roles/RoleList': AdminListSort & {
            roles?: App.Http.Data.Admin.Manage.Roles.AdminRoleData[]
        }
        'manage/Roles/RoleCreate': {}
        'manage/Roles/RoleEdit': App.Http.Data.Admin.Manage.Roles.AdminRoleEditPageData
        'manage/Roles/RolePermissionSelect': App.Http.Data.Admin.Manage.Roles.AdminRolePermissionSelectPageData
        'manage/Roles/RoleAccountList': AdminListSort & {
            accounts?: AdminPaginator<App.Http.Data.Admin.Manage.Accounts.AdminAccountData>
            role: App.Http.Data.Admin.Manage.Roles.AdminRoleData
        }
        'manage/Donations/DonationList': AdminListSort & {
            donations?: AdminPaginator<App.Http.Data.Admin.Manage.Donations.AdminDonationData>
        }
        'manage/Donations/DonationCreate': {}
        'manage/Donations/DonationShow': App.Http.Data.Admin.Manage.Donations.AdminDonationPageData
        'manage/Donations/DonationEdit': App.Http.Data.Admin.Manage.Donations.AdminDonationPageData
        'manage/DonationPerks/DonationPerkList': AdminListSort & {
            perks?: AdminPaginator<App.Http.Data.Admin.Manage.Donations.AdminDonationPerkData>
        }
        'manage/DonationPerks/DonationPerkCreate': App.Http.Data.Admin.Manage.Donations.AdminDonationPerkCreatePageData
        'manage/DonationPerks/DonationPerkEdit': App.Http.Data.Admin.Manage.Donations.AdminDonationPerkEditPageData
        'manage/Cosmetics/CosmeticList': AdminListSort & {
            cosmetics?: AdminPaginator<App.Http.Data.Admin.Manage.Shop.AdminCosmeticData>
            slots: { value: App.Domains.Cosmetics.Data.CosmeticSlot, label: string }[]
        }
        'manage/Cosmetics/CosmeticCreate': App.Http.Data.Admin.Manage.Shop.AdminCosmeticCreatePageData
        'manage/Cosmetics/CosmeticEdit': App.Http.Data.Admin.Manage.Shop.AdminCosmeticEditPageData
        'manage/Perks/PerkList': AdminListSort & {
            perks?: AdminPaginator<App.Http.Data.Admin.Manage.Shop.AdminPerkData>
        }
        'manage/Perks/PerkCreate': App.Http.Data.Admin.Manage.Shop.AdminPerkCreatePageData
        'manage/Perks/PerkEdit': App.Http.Data.Admin.Manage.Shop.AdminPerkEditPageData
        'manage/Products/ProductList': AdminListSort & {
            products?: AdminPaginator<App.Http.Data.Admin.Manage.Shop.AdminProductData>
        }
        'manage/Products/ProductCreate': {}
        'manage/Products/ProductEdit': App.Http.Data.Admin.Manage.Shop.AdminProductEditPageData
        'manage/ShopItems/ShopItemList': AdminListSort & {
            items?: AdminPaginator<App.Http.Data.Admin.Manage.Shop.AdminShopItemData>
        }
        'manage/ShopItems/ShopItemCreate': App.Http.Data.Admin.Manage.Shop.AdminShopItemCreatePageData
        'manage/ShopItems/ShopItemEdit': App.Http.Data.Admin.Manage.Shop.AdminShopItemEditPageData
        'manage/CurrencyPayments/CurrencyPaymentList': AdminListSort & {
            payments?: AdminPaginator<App.Http.Data.Admin.Manage.Shop.AdminCurrencyPaymentData>
        }
        'manage/Purchases/PurchaseList': AdminListSort & {
            purchases?: AdminPaginator<App.Http.Data.Admin.Manage.Shop.AdminPurchaseData>
        }
        'manage/Permissions/PermissionList': App.Http.Data.Admin.Manage.Permissions.AdminPermissionListPageData
        'manage/Players/PlayerList': AdminListSort & {
            players?: AdminPaginator<App.Http.Data.Admin.Manage.Players.AdminPlayerListData>
        }
        'manage/Players/PlayerCreate': {}
        'manage/Players/PlayerEdit': App.Http.Data.Admin.Manage.Players.AdminPlayerPageData
        'manage/Players/PlayerShow': App.Http.Data.Admin.Manage.Players.AdminPlayerPageData
        'manage/Discord/DiscordRoleMappingList': App.Http.Data.Admin.Manage.AdminDiscordRoleMappingListPageData
        'manage/PassportClients/PassportClientList': App.Http.Data.Admin.Manage.PassportClients.AdminPassportClientListPageData
        'manage/PassportClients/PassportClientEdit': App.Http.Data.Admin.Manage.PassportClients.AdminPassportClientEditPageData
        'manage/Home': App.Http.Data.Admin.Manage.AdminManageHomePageData
        'manage/MinecraftConfig/MinecraftConfig': App.Http.Data.Admin.Manage.Minecraft.AdminMinecraftConfigPageData
        'manage/PlayerMail/PlayerMailList': App.Http.Data.Admin.Manage.PlayerMail.AdminPlayerMailListPageData
        'manage/PlayerMail/PlayerMailCreate': App.Http.Data.Admin.Manage.PlayerMail.PlayerMailComposePageData
        'manage/PlayerMail/PlayerMailShow': App.Http.Data.Admin.Manage.PlayerMail.AdminPlayerMailPageData
    }
}

export {}
