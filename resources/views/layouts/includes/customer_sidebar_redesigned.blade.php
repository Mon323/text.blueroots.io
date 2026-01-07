<!-- ✨ REDESIGNED SIDEBAR: Modern Black Theme with shadcn/ui Components -->
<div class="nexus-sidebar-redesign" x-data="">

    @if(auth('customer')->user() && auth('customer')->user()->type=='staff')
    <!-- Staff Navigation -->
    <div class="sidebar-item">
        <span class="inbox_counter counter d-none">0</span>
        <a href="{{route('customer.chat.index')}}" class="sidebar-link {{isSidebarActive('customer.chat.index') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-sms"></i>
            <span class="sidebar-text">{{trans('customer.chat')}}</span>
        </a>
    </div>
    @else
    <!-- Wallet Balance Card -->
    <div class="sidebar-wallet-card">
        <div class="wallet-header">
            <span class="wallet-label">{{trans('customer.balance')}}</span>
            @if(Module::has('PaymentGateway') && Module::find('PaymentGateway')->isEnabled())
            <button class="topUpBtn wallet-topup-btn">
                {{trans('customer.top_up')}}
            </button>
            @endif
        </div>
        <div class="wallet-balance">
            <span class="balance-amount">{{auth('customer')->user() && wallet() && isset(wallet()->credit) ? wallet()->credit : 0}}</span>
            <span class="balance-available">({{trans('customer.available')}})</span>
        </div>
    </div>

    <!-- Quick Send -->
    <div class="sidebar-item">
        <a href="{{route('customer.smsbox.compose')}}" class="sidebar-link {{isSidebarActive('customer.compose') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-plus-circle icon-compose"></i>
            <span class="sidebar-text">{{trans('customer.quick_send')}}</span>
        </a>
    </div>

    <!-- Dashboard -->
    <div class="sidebar-item">
        <a href="{{route('customer.dashboard')}}" class="sidebar-link {{isSidebarActive('customer.dashboard') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-tachometer-alt icon-dashboard"></i>
            <span class="sidebar-text">{{trans('customer.statistics')}}</span>
        </a>
    </div>

    <!-- Section Header: Campaign Management -->
    <div class="sidebar-section-header">
        <span class="section-title">{{ trans('customer.campaign_management') }}</span>
    </div>

    <!-- Campaign Dropdown -->
    <div class="sidebar-dropdown" x-data="{ open: {{isSidebarTrue(['customer.campaign.index','customer.campaign.create','customer.campaign.create.beta','customer.sms.template.*']) ? 'true' : 'false'}} }">
        <div class="sidebar-dropdown-trigger" @click="open = !open">
            <div class="sidebar-link {{isSidebarTrue(['customer.campaign.index','customer.campaign.create','customer.campaign.create.beta','customer.sms.template.*']) ? 'active' : ''}}">
                <i class="sidebar-icon fa fa-bullhorn icon-campaign"></i>
                <span class="sidebar-text">{{trans('customer.campaign')}}</span>
                <i class="sidebar-arrow fas fa-chevron-down" :class="{ 'rotate-180': open }"></i>
            </div>
        </div>
        <div class="sidebar-dropdown-content" x-show="open" x-transition>
            {{-- Hidden: Use Beta Version Instead --}}
            {{-- <div class="sidebar-subitem">
                <a href="{{route('customer.campaign.create')}}" class="sidebar-sublink {{isSidebarActive('customer.campaign.create') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-plus"></i>
                    <span class="sidebar-subtext">{{trans('customer.campaign_create')}}</span>
                </a>
            </div> --}}
            <div class="sidebar-subitem">
                <a href="{{route('customer.campaign.create.beta')}}" class="sidebar-sublink {{isSidebarActive('customer.campaign.create.beta') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-plus"></i>
                    <span class="sidebar-subtext">
                        {{trans('customer.campaign_create')}}
                    </span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.campaign.index')}}" class="sidebar-sublink {{isSidebarActive('customer.campaign.index') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-list"></i>
                    <span class="sidebar-subtext">{{trans('customer.campaign_list')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.sms.template.index')}}" class="sidebar-sublink {{isSidebarActive('customer.sms.template.*') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-file-text"></i>
                    <span class="sidebar-subtext">{{trans('customer.create_sms_template')}}</span>
                </a>
            </div>
        </div>
    </div>


    @if(auth('customer')->user() && auth('customer')->user()->plan && auth('customer')->user()->plan->is_current == 'yes' && auth('customer')->user()->plan->dlt == 'yes')
    <!-- DLT Campaign Dropdown -->
    <div class="sidebar-dropdown" x-data="{ open: {{isSidebarTrue(['customer.dlt.campaign','customer.dlt.campaign.*','customer.dlt.template','customer.headerid.request']) ? 'true' : 'false'}} }">
        <div class="sidebar-dropdown-trigger" @click="open = !open">
            <div class="sidebar-link {{isSidebarTrue(['customer.dlt.campaign','customer.dlt.campaign.*','customer.dlt.template','customer.headerid.request']) ? 'active' : ''}}">
                <i class="sidebar-icon fa fa-bullhorn icon-dlt"></i>
                <span class="sidebar-text">{{trans('customer.dlt_campaign')}}</span>
                <i class="sidebar-arrow fas fa-chevron-down" :class="{ 'rotate-180': open }"></i>
            </div>
        </div>
        <div class="sidebar-dropdown-content" x-show="open" x-transition>
            <div class="sidebar-subitem">
                <a href="{{route('customer.dlt.campaign.create')}}" class="sidebar-sublink {{isSidebarActive('customer.dlt.campaign.create') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-plus"></i>
                    <span class="sidebar-subtext">{{trans('customer.campaign_create')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.dlt.campaign')}}" class="sidebar-sublink {{isSidebarActive('customer.dlt.campaign') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-list"></i>
                    <span class="sidebar-subtext">{{trans('customer.campaign_list')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.dlt.template')}}" class="sidebar-sublink {{isSidebarActive('customer.dlt.template') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-file-text"></i>
                    <span class="sidebar-subtext">{{trans('customer.dlt_template')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.headerid.request')}}" class="sidebar-sublink {{isSidebarActive('customer.headerid.request') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-id-card"></i>
                    <span class="sidebar-subtext">{{trans('customer.header_id_request')}}</span>
                </a>
            </div>
        </div>
    </div>
    @endif

    <!-- Contacts Dropdown -->
    <div class="sidebar-dropdown" x-data="{ open: {{isSidebarTrue(['customer.opt.out.number','customer.group.records','customer.label.*','customer.contacts.*','customer.groups.*']) ? 'true' : 'false'}} }">
        <div class="sidebar-dropdown-trigger" @click="open = !open">
            <div class="sidebar-link {{isSidebarTrue(['customer.opt.out.number','customer.group.records','customer.label.*','customer.contacts.*','customer.groups.*']) ? 'active' : ''}}">
                <i class="sidebar-icon fas fa-address-book icon-phonebook"></i>
                <span class="sidebar-text">Contacts</span>
                <i class="sidebar-arrow fas fa-chevron-down" :class="{ 'rotate-180': open }"></i>
            </div>
        </div>
        <div class="sidebar-dropdown-content" x-show="open" x-transition>
            <div class="sidebar-subitem">
                <a href="{{route('customer.contacts.index')}}" class="sidebar-sublink {{isSidebarActive('customer.contacts.*') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-list"></i>
                    <span class="sidebar-subtext">{{trans('customer.list')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.groups.index')}}" class="sidebar-sublink {{isSidebarActive('customer.groups.*') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-layer-group"></i>
                    <span class="sidebar-subtext">{{trans('customer.groups')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.group.records')}}" class="sidebar-sublink {{isSidebarActive('customer.group.records') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-tools"></i>
                    <span class="sidebar-subtext">{{trans('customer.builder')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.label.index')}}" class="sidebar-sublink {{isSidebarActive('customer.label.*') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-tags"></i>
                    <span class="sidebar-subtext">{{trans('customer.labels')}}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Section Header: Message Hub -->
    <div class="sidebar-section-header">
        <span class="section-title">{{ trans('customer.message_hub') }}</span>
    </div>

    <!-- Message Overview -->
    <div class="sidebar-item">
        <a href="{{route('customer.smsbox.overview')}}" class="sidebar-link {{isSidebarActive('customer.smsbox.overview') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-envelope icon-messages"></i>
            <span class="sidebar-text">{{trans('customer.message_overview')}}</span>
        </a>
    </div>

    <!-- Chat Box Dropdown -->
    <div class="sidebar-dropdown" x-data="{ open: {{isSidebarTrue(['customer.chat.index','customer.chat.beta','customer.chat.response']) ? 'true' : 'false'}} }">
        <div class="sidebar-dropdown-trigger" @click="open = !open">
            <div class="sidebar-link {{isSidebarTrue(['customer.chat.index','customer.chat.beta','customer.chat.response']) ? 'active' : ''}}">
                <i class="sidebar-icon fas fa-sms icon-chat"></i>
                <span class="sidebar-text">{{trans('customer.chat_box')}}</span>
                <i class="sidebar-arrow fas fa-chevron-down" :class="{ 'rotate-180': open }"></i>
            </div>
        </div>
        <div class="sidebar-dropdown-content" x-show="open" x-transition>
            <div class="sidebar-subitem">
                <a target="_blank" href="{{route('customer.chat.beta')}}" class="sidebar-sublink {{isSidebarActive('customer.chat.beta') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-comments" style="color: #3b82f6;"></i>
                    <span class="sidebar-subtext">
                        {{trans('customer.chat')}} (Beta)
                        <span class="beta-badge">NEW</span>
                    </span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.chat.response')}}" class="sidebar-sublink {{isSidebarActive('customer.chat.response') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-reply"></i>
                    <span class="sidebar-subtext">{{trans('customer.chat_response')}}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Auto Responder -->
    <div class="sidebar-item">
        <a href="{{route('customer.responders.index')}}" class="sidebar-link {{isSidebarActive('customer.responders.*') ? 'active' : ''}}">
            <i class="sidebar-icon fa fa-window-maximize icon-responder"></i>
            <span class="sidebar-text">{{trans('customer.auto_responder')}}</span>
        </a>
    </div>

    <!-- Response Scripts -->
    <div class="sidebar-item">
        <a href="{{route('customer.response.scripts.index')}}" class="sidebar-link {{isSidebarActive('customer.response.scripts.*') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-file-code icon-scripts"></i>
            <span class="sidebar-text">Response Scripts</span>
        </a>
    </div>

    <!-- Section Header: Sending Config -->
    <div class="sidebar-section-header">
        <span class="section-title">{{ trans('customer.sending_config') }}</span>
    </div>

    <!-- Sender Dropdown -->
    <div class="sidebar-dropdown" x-data="{ open: {{isSidebarTrue(['customer.numbers*','customer.from-group.*','customer.sender-id.*','customer.whatsapp.numbers','customer.groups.*']) ? 'true' : 'false'}} }">
        <div class="sidebar-dropdown-trigger" @click="open = !open">
            <div class="sidebar-link {{isSidebarTrue(['customer.numbers.*','customer.from-group.*','customer.sender-id.*','customer.whatsapp.numbers','customer.groups.*']) ? 'active' : ''}}">
                <i class="sidebar-icon fab fa-telegram icon-sender"></i>
                <span class="sidebar-text">{{trans('customer.sender')}}</span>
                <i class="sidebar-arrow fas fa-chevron-down" :class="{ 'rotate-180': open }"></i>
            </div>
        </div>
        <div class="sidebar-dropdown-content" x-show="open" x-transition>
            <div class="sidebar-subitem">
                <a href="{{route('customer.numbers.phone_numbers')}}" class="sidebar-sublink {{isSidebarActive('customer.numbers.phone_numbers') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-phone"></i>
                    <span class="sidebar-subtext">{{trans('customer.phone_number')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.sender-id.index')}}" class="sidebar-sublink {{isSidebarActive('customer.sender-id*') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-id-card"></i>
                    <span class="sidebar-subtext">{{trans('customer.sender_id')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.from-group.index')}}" class="sidebar-sublink {{isSidebarActive('customer.from-group.*') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-users"></i>
                    <span class="sidebar-subtext">{{trans('customer.from_group')}}</span>
                </a>
            </div>
        </div>
    </div>


    <!-- Section Header: Extra -->
    <div class="sidebar-section-header">
        <span class="section-title">{{ trans('customer.extra') }}</span>
    </div>

    <!-- Reports Dropdown -->
    <div class="sidebar-dropdown" x-data="{ open: {{isSidebarTrue(['customer.transactions','customer.message.reports']) ? 'true' : 'false'}} }">
        <div class="sidebar-dropdown-trigger" @click="open = !open">
            <div class="sidebar-link {{isSidebarTrue(['customer.transactions','customer.message.reports']) ? 'active' : ''}}">
                <i class="sidebar-icon fa fa-chart-bar icon-reports"></i>
                <span class="sidebar-text">{{trans('customer.report')}}</span>
                <i class="sidebar-arrow fas fa-chevron-down" :class="{ 'rotate-180': open }"></i>
            </div>
        </div>
        <div class="sidebar-dropdown-content" x-show="open" x-transition>
            <div class="sidebar-subitem">
                <a href="{{route('customer.transactions')}}" class="sidebar-sublink {{isSidebarActive('customer.transactions') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-credit-card"></i>
                    <span class="sidebar-subtext">{{trans('customer.transaction')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.message.reports')}}" class="sidebar-sublink {{isSidebarActive('customer.message.reports') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-envelope"></i>
                    <span class="sidebar-subtext">{{trans('customer.section_messages')}}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Package -->
    <div class="sidebar-item">
        <a href="{{route('customer.billing.index')}}" class="sidebar-link {{isSidebarActive('customer.billing.*') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-file-invoice-dollar icon-billing"></i>
            <span class="sidebar-text">{{trans('customer.package')}}</span>
        </a>
    </div>

    <!-- Ticket -->
    <div class="sidebar-item">
        <a href="{{route('customer.ticket.index')}}" class="sidebar-link {{isSidebarActive('customer.ticket.index') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-question-circle icon-ticket"></i>
            <span class="sidebar-text">{{trans('admin.ticket.ticket')}}</span>
        </a>
    </div>

    @if(api_availability())
    <!-- API -->
    <div class="sidebar-item">
        <a href="{{route('customer.authorization.token.create')}}" class="sidebar-link {{isSidebarActive('customer.authorization.token.create') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-laptop-code icon-api"></i>
            <span class="sidebar-text">{{trans('customer.api')}}</span>
        </a>
    </div>
    @endif

    @if(auth('customer')->user() && auth('customer')->user()->type=='reseller')
    @if(checkModule('landing_page'))
    <!-- Frontend -->
    <div class="sidebar-item">
        <a href="{{route('customer.template')}}" class="sidebar-link {{isSidebarActive('customer.template') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-laptop"></i>
            <span class="sidebar-text">{{trans('customer.front_end')}}</span>
        </a>
    </div>
    @endif
    @endif

    <!-- Section Header: Settings -->
    <div class="sidebar-section-header">
        <span class="section-title">{{ trans('customer.settings_big') }}</span>
    </div>

    <!-- Settings -->
    <div class="sidebar-item">
        <a href="{{route('customer.settings.index')}}" class="sidebar-link {{isSidebarActive('customer.settings.*') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-cog icon-settings"></i>
            <span class="sidebar-text">{{trans('customer.settings')}}</span>
        </a>
    </div>

    @if(auth('customer')->user() && auth('customer')->user()->type=='reseller')
    <!-- Section Header: Reseller Panel -->
    <div class="sidebar-section-header">
        <span class="section-title">{{trans('customer.reseller_panel')}}</span>
    </div>

    <!-- Reseller Customer -->
    <div class="sidebar-item">
        <a href="{{route('customer.reseller-customers.index')}}" class="sidebar-link {{isSidebarActive('customer.reseller-customers.*') ? 'active' : ''}}">
            <i class="sidebar-icon fa fa-users icon-reseller"></i>
            <span class="sidebar-text">{{trans('customer.customer')}}</span>
        </a>
    </div>

    <!-- Reseller TopUp Request -->
    <div class="sidebar-item">
        <span class="topup_counter counter d-none">0</span>
        <a href="{{route('customer.topup.request')}}" class="sidebar-link {{isSidebarActive('customer.topup.request') ? 'active' : ''}}">
            <i class="sidebar-icon fa fa-credit-card icon-billing"></i>
            <span class="sidebar-text">{{trans('admin.topup_request')}}</span>
        </a>
    </div>

    <!-- Reseller Plan -->
    <div class="sidebar-item">
        <span class="plan_counter counter d-none">0</span>
        <a href="{{route('customer.plans.index')}}" class="sidebar-link {{isSidebarActive('customer.plans.*') ? 'active' : ''}}">
            <i class="sidebar-icon fa fa-clipboard-list"></i>
            <span class="sidebar-text">{{trans('customer.plan')}}</span>
        </a>
    </div>

    <!-- Reseller Coverage -->
    <div class="sidebar-item">
        <a href="{{route('customer.coverage.index')}}" class="sidebar-link {{isSidebarActive('customer.coverage.*') ? 'active' : ''}}">
            <i class="sidebar-icon fa fa-globe"></i>
            <span class="sidebar-text">{{trans('customer.coverage')}}</span>
        </a>
    </div>

    <!-- Reseller Reports Dropdown -->
    <div class="sidebar-dropdown" x-data="{ open: {{isSidebarTrue(['customer.user.message.reports','customer.user.transactions']) ? 'true' : 'false'}} }">
        <div class="sidebar-dropdown-trigger" @click="open = !open">
            <div class="sidebar-link {{isSidebarTrue(['customer.user.message.reports','customer.user.transactions']) ? 'active' : ''}}">
                <i class="sidebar-icon fa fa-chart-line icon-reports"></i>
                <span class="sidebar-text">{{trans('customer.report')}}</span>
                <i class="sidebar-arrow fas fa-chevron-down" :class="{ 'rotate-180': open }"></i>
            </div>
        </div>
        <div class="sidebar-dropdown-content" x-show="open" x-transition>
            <div class="sidebar-subitem">
                <a href="{{route('customer.user.transactions')}}" class="sidebar-sublink {{isSidebarActive('customer.user.transactions') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-credit-card"></i>
                    <span class="sidebar-subtext">{{trans('customer.transactions')}}</span>
                </a>
            </div>
            <div class="sidebar-subitem">
                <a href="{{route('customer.user.message.reports')}}" class="sidebar-sublink {{isSidebarActive('customer.user.message.reports') ? 'active' : ''}}">
                    <i class="sidebar-subicon fa fa-envelope"></i>
                    <span class="sidebar-subtext">{{trans('admin.section_message')}}</span>
                </a>
            </div>
        </div>
    </div>
    @endif
    @endif
</div>