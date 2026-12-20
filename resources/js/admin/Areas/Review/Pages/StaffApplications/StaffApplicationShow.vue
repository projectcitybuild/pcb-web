<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import { Head } from '@inertiajs/vue3'
import Card from '../../../../Components/Card.vue'
import MinecraftAvatar from '../../../../Components/MinecraftAvatar.vue'
import { distance } from '../../../../Utilities/DateFormatter'
import { computed } from 'vue'
import SvgIcon from '../../../../Components/SvgIcon.vue'
import OutlinedButton from '../../../../Components/OutlinedButton.vue'
import Pill from '../../../../Components/Pill.vue'
import ReviewDiscussion from '../../../../Components/ReviewDiscussion.vue'
import { Icons } from '../../../../Components/SvgIcon.vue'
import Badge from '../../../../Components/Badge.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import DateTime from '../../../../Components/DateTime.vue'
import StaffApplicationDecision from './Partials/StaffApplicationDecision.vue'
import StaffApplicationDecisionForm from './Partials/StaffApplicationDecisionForm.vue'
import { staffApplicationStatuses, staffTeamLabels } from './Partials/staffApplicationLabels'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['review/StaffApplications/StaffApplicationShow']>()

const hasDecision = computed(() => props.application.status !== 'pending')
const status = computed(() => staffApplicationStatuses[props.application.status])

const waitingTime = computed(() => props.application.closed_at
    ? distance(props.application.created_at, props.application.closed_at)
    : distance(props.application.created_at))

const player = computed(() => props.application.account?.minecraft_account?.at(0))

const sections = computed(() => [
    {
        title: 'About the applicant',
        answers: [
            { label: 'Minecraft username', value: props.application.minecraft_alias },
            { label: 'Discord username', value: props.application.discord_username },
            { label: 'Real name', value: props.application.real_name },
            { label: 'Age', value: String(props.application.age) },
            { label: 'Pronouns', value: props.application.pronouns },
            { label: 'PCB services used regularly', value: props.application.services_used.join(', ') },
            { label: 'Country', value: props.application.country },
            { label: 'Time zone', value: props.application.timezone },
            { label: 'Previously banned from PCB services', value: props.application.has_been_banned ? 'Yes' : 'No' },
            { label: 'Why were you banned?', value: props.application.ban_explanation },
        ],
    },
    {
        title: 'Application details',
        answers: [
            { label: 'Team', value: staffTeamLabels[props.application.team] },
            { label: 'Recommended by', value: props.application.recommended_by },
            { label: 'Why would you like to apply and what could you contribute?', value: props.application.motivation },
            { label: 'Other information', value: props.application.additional_information },
            { label: 'Staff roles on other Minecraft servers', value: props.application.other_server_positions },
        ],
    },
])
</script>

<template>
    <div>
        <Head :title="'Staff Application: ' + application.id" />

        <PageHeader
            :title="`Staff Application #${application.id}`"
            description="Review the applicant's answers and discuss the application with the staff team."
            class="mb-4"
        >
            <template #actions>
                <Badge dot :variant="status.variant">{{ status.label }}</Badge>
                <span class="inline-flex items-center gap-2 text-sm text-muted">
                    <SvgIcon :svg="Icons.clock" class="size-5" />
                    {{ hasDecision ? 'Resolved in' : 'Open for' }}
                    <strong class="text-foreground">{{ waitingTime }}</strong>
                </span>
            </template>
        </PageHeader>

        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-[minmax(16rem,0.8fr)_minmax(0,1.8fr)]">
            <section aria-label="Applicant details">
                <Card padding="none">
                    <div class="p-4">
                        <h2 class="text-base font-semibold">{{ player ? 'Player' : 'Account' }}</h2>
                    </div>

                    <div class="flex items-center gap-2 p-4">
                        <template v-if="player">
                            <MinecraftAvatar :uuid="player.uuid" :size="36" class="shadow-lg" />
                            <a
                                :href="Routes.manage.players.show(player.id)"
                                class="text-lg font-semibold text-primary-active underline-offset-2 hover:underline"
                            >
                                {{ player.alias }}
                            </a>
                        </template>
                        <a
                            v-else
                            :href="Routes.manage.accounts.show(application.account_id)"
                            class="font-medium text-primary-active underline-offset-2 hover:underline"
                        >
                            {{ application.account?.username ?? 'Account' }}
                        </a>
                    </div>

                    <div class="space-y-4 border-t border-border p-4">
                        <h2 class="text-base font-semibold">Current Roles</h2>

                        <div class="flex flex-wrap gap-2">
                            <Pill
                                v-for="role in application.account?.roles ?? []"
                                :key="role.id"
                                variant="default"
                            >
                                {{ role.name }}
                            </Pill>
                        </div>
                        <span v-if="(application.account?.roles?.length ?? 0) === 0" class="text-sm text-muted">None</span>
                    </div>

                    <div class="p-4">
                        <a :href="Routes.staffApplicationStatus(application.id)">
                            <OutlinedButton variant="secondary" class="w-full">
                                <SvgIcon :svg="Icons.eye" />
                                View Application As Applicant
                            </OutlinedButton>
                        </a>
                    </div>
                </Card>
            </section>

            <section aria-label="Application review" class="min-w-0">
                <Card v-if="!hasDecision" variant="warning" class="mb-4">
                    <h2 class="mb-2 flex items-center gap-2 text-base font-semibold text-warning">
                        <SvgIcon :svg="Icons.hourglass" class="size-6" aria-hidden="true" />
                        Review in progress
                    </h2>
                    <p class="text-sm leading-6 text-foreground">
                        Discuss the application with the staff team in its Discord thread, then record the final decision in the review panel.
                    </p>
                </Card>

                <Card
                    v-for="section in sections"
                    :key="section.title"
                    padding="none"
                    class="mb-4"
                >
                    <div class="border-b border-border p-4">
                        <h2 class="text-base font-semibold">{{ section.title }}</h2>
                    </div>

                    <ul class="space-y-6 p-4">
                        <template v-for="answer in section.answers" :key="answer.label">
                            <li v-if="answer.value">
                                <h3 class="mb-2 text-sm font-semibold text-muted">{{ answer.label }}</h3>
                                <div class="break-words whitespace-pre-wrap text-sm leading-6 text-foreground">{{ answer.value }}</div>
                            </li>
                        </template>
                    </ul>
                </Card>

                <Card padding="none" class="mb-4">
                    <dl class="flex items-center justify-between gap-2 p-4">
                        <dt class="text-sm text-muted">Submitted At</dt>
                        <dd class="text-sm text-foreground">
                            <DateTime :value="application.created_at" />
                        </dd>
                    </dl>
                </Card>

                <ReviewDiscussion
                    v-if="canViewDiscussion"
                    :discussion="discussion"
                    :messages-url="Routes.review.staffApplications.discussionMessages(application.id)"
                    class="mb-4"
                />

                <StaffApplicationDecision
                    v-if="hasDecision"
                    :application="application"
                    class="mb-4"
                />
                <StaffApplicationDecisionForm
                    v-else-if="canDecide"
                    :application="application"
                />
            </section>
        </div>
    </div>
</template>
