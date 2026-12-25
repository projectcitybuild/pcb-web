declare global {
    interface AdminManagePageProps {
        'manage/Accounts/AccountShow': App.Http.Data.AdminAccountPageData
        'manage/Accounts/AccountDeletionArchive': App.Http.Data.AdminAccountDeletionArchivePageData
        'manage/Accounts/AccountList': AdminListSort & {
            accounts?: AdminPaginator<App.Http.Data.AdminAccountData>
        }
        'manage/Accounts/AccountEdit': App.Http.Data.AdminAccountPageData
        'manage/Accounts/AccountCreate': {}
        'manage/Accounts/AccountPlayerSelect': App.Http.Data.AdminAccountPlayerSelectPageData
        'manage/Accounts/AccountRoleSelect': App.Http.Data.AdminAccountRoleSelectPageData
        'manage/Accounts/AccountBadgeSelect': App.Http.Data.AdminAccountBadgeSelectPageData
        'manage/Badges/BadgeList': AdminListSort & {
            badges?: AdminPaginator<App.Http.Data.AdminAccountBadgeData>
        }
        'manage/Badges/BadgeCreate': {}
        'manage/Badges/BadgeEdit': App.Http.Data.AdminBadgeEditPageData
        'manage/Badges/BadgeAccountList': AdminListSort & {
            accounts?: AdminPaginator<App.Http.Data.AdminAccountData>
            badge: App.Http.Data.AdminAccountBadgeData
        }
        'manage/Trophies/TrophyList': AdminListSort & {
            trophies?: AdminPaginator<App.Http.Data.AdminTrophyData>
            event: App.Http.Data.AdminEventOptionData | null
        }
        'manage/Trophies/TrophyCreate': App.Http.Data.AdminTrophyCreatePageData
        'manage/Trophies/TrophyEdit': App.Http.Data.AdminTrophyEditPageData
        'manage/Milestones/MilestoneList': AdminListSort & {
            milestones?: AdminPaginator<App.Http.Data.AdminMilestoneData>
        }
        'manage/Milestones/MilestoneCreate': App.Http.Data.AdminMilestoneCreatePageData
        'manage/Milestones/MilestoneEdit': App.Http.Data.AdminMilestoneEditPageData
        'manage/Events/EventList': AdminListSort & {
            events?: AdminPaginator<App.Http.Data.AdminEventData>
        }
        'manage/Events/EventCreate': {}
        'manage/Events/EventEdit': App.Http.Data.AdminEventEditPageData
        'manage/Homes/HomeList': AdminListSort & {
            homes?: AdminPaginator<App.Http.Data.MinecraftHomeData>
        }
        'manage/Homes/HomeCreate': App.Http.Data.AdminHomeCreatePageData
        'manage/Homes/HomeEdit': App.Http.Data.AdminHomeEditPageData
        'manage/Warps/WarpList': AdminListSort & {
            warps?: AdminPaginator<App.Http.Data.MinecraftWarpData>
        }
        'manage/Warps/WarpCreate': App.Http.Data.AdminWarpCreatePageData
        'manage/Warps/WarpEdit': App.Http.Data.AdminWarpEditPageData
        'manage/Worlds/WorldList': AdminListSort & {
            worlds?: AdminPaginator<App.Http.Data.MinecraftWorldData>
        }
        'manage/Worlds/WorldCreate': {}
        'manage/Worlds/WorldEdit': App.Http.Data.AdminWorldEditPageData
        'manage/Servers/ServerList': App.Http.Data.AdminServerListPageData
        'manage/Servers/ServerCreate': {}
        'manage/Servers/ServerEdit': App.Http.Data.AdminServerEditPageData
        'manage/ServerTokens/ServerTokenList': App.Http.Data.AdminServerTokenListPageData
        'manage/ServerTokens/ServerTokenCreate': App.Http.Data.AdminServerTokenCreatePageData
        'manage/ServerTokens/ServerTokenEdit': App.Http.Data.AdminServerTokenEditPageData
        'manage/PlayerBans/PlayerBanList': AdminListSort & {
            bans?: AdminPaginator<App.Http.Data.AdminGamePlayerBanData>
        }
        'manage/PlayerBans/PlayerBanCreate': {}
        'manage/PlayerBans/PlayerBanEdit': App.Http.Data.AdminPlayerBanEditPageData
        'manage/IPBans/IPBanList': AdminListSort & {
            bans?: AdminPaginator<App.Http.Data.AdminGameIPBanData>
        }
        'manage/IPBans/IPBanCreate': {}
        'manage/IPBans/IPBanEdit': App.Http.Data.AdminIPBanEditPageData
        'manage/Warnings/WarningList': AdminListSort & {
            warnings?: AdminPaginator<App.Http.Data.AdminPlayerWarningData>
        }
        'manage/Warnings/WarningCreate': {}
        'manage/Warnings/WarningEdit': App.Http.Data.AdminWarningEditPageData
        'manage/Roles/RoleList': AdminListSort & {
            roles?: App.Http.Data.AdminRoleData[]
        }
        'manage/Roles/RoleCreate': {}
        'manage/Roles/RoleEdit': App.Http.Data.AdminRoleEditPageData
        'manage/Roles/RolePermissionSelect': App.Http.Data.AdminRolePermissionSelectPageData
        'manage/Roles/RoleAccountList': AdminListSort & {
            accounts?: AdminPaginator<App.Http.Data.AdminAccountData>
            role: App.Http.Data.AdminRoleData
        }
        'manage/Donations/DonationList': AdminListSort & {
            donations?: AdminPaginator<App.Http.Data.AdminDonationData>
        }
        'manage/Donations/DonationCreate': {}
        'manage/Donations/DonationShow': App.Http.Data.AdminDonationPageData
        'manage/Donations/DonationEdit': App.Http.Data.AdminDonationPageData
        'manage/DonationPerks/DonationPerkList': AdminListSort & {
            perks?: AdminPaginator<App.Http.Data.AdminDonationPerkData>
        }
        'manage/DonationPerks/DonationPerkCreate': App.Http.Data.AdminDonationPerkCreatePageData
        'manage/DonationPerks/DonationPerkEdit': App.Http.Data.AdminDonationPerkEditPageData
        'manage/Cosmetics/CosmeticList': AdminListSort & {
            cosmetics?: AdminPaginator<App.Http.Data.AdminCosmeticData>
            slots: { value: App.Domains.Cosmetics.Data.CosmeticSlot, label: string }[]
        }
        'manage/Cosmetics/CosmeticCreate': App.Http.Data.AdminCosmeticCreatePageData
        'manage/Cosmetics/CosmeticEdit': App.Http.Data.AdminCosmeticEditPageData
        'manage/Perks/PerkList': AdminListSort & {
            perks?: AdminPaginator<App.Http.Data.AdminPerkData>
        }
        'manage/Perks/PerkCreate': App.Http.Data.AdminPerkCreatePageData
        'manage/Perks/PerkEdit': App.Http.Data.AdminPerkEditPageData
        'manage/Products/ProductList': AdminListSort & {
            products?: AdminPaginator<App.Http.Data.AdminProductData>
        }
        'manage/Products/ProductCreate': {}
        'manage/Products/ProductEdit': App.Http.Data.AdminProductEditPageData
        'manage/ShopItems/ShopItemList': AdminListSort & {
            items?: AdminPaginator<App.Http.Data.AdminShopItemData>
        }
        'manage/ShopItems/ShopItemCreate': App.Http.Data.AdminShopItemCreatePageData
        'manage/ShopItems/ShopItemEdit': App.Http.Data.AdminShopItemEditPageData
        'manage/CurrencyPayments/CurrencyPaymentList': AdminListSort & {
            payments?: AdminPaginator<App.Http.Data.AdminCurrencyPaymentData>
        }
        'manage/Purchases/PurchaseList': AdminListSort & {
            purchases?: AdminPaginator<App.Http.Data.AdminPurchaseData>
        }
        'manage/Permissions/PermissionList': App.Http.Data.AdminPermissionListPageData
        'manage/Players/PlayerList': AdminListSort & {
            players?: AdminPaginator<App.Http.Data.MinecraftPlayerData>
        }
        'manage/Players/PlayerCreate': {}
        'manage/Players/PlayerEdit': App.Http.Data.AdminPlayerPageData
        'manage/Players/PlayerShow': App.Http.Data.AdminPlayerPageData
        'manage/Discord/DiscordRoleMappingList': App.Http.Data.AdminDiscordRoleMappingListPageData
        'manage/PassportClients/PassportClientList': App.Http.Data.AdminPassportClientListPageData
        'manage/PassportClients/PassportClientEdit': App.Http.Data.AdminPassportClientEditPageData
        'manage/Home': App.Http.Data.AdminManageHomePageData
        'manage/MinecraftConfig/MinecraftConfig': App.Http.Data.AdminMinecraftConfigPageData
        'manage/PlayerMail/PlayerMailList': App.Http.Data.AdminPlayerMailListPageData
        'manage/PlayerMail/PlayerMailCreate': App.Http.Data.PlayerMailComposePageData
        'manage/PlayerMail/PlayerMailShow': App.Http.Data.AdminPlayerMailPageData
    }
}

export {}
