<!-- ✨ REDESIGNED SIDEBAR: Modern Black Theme with shadcn/ui Components -->
<div class="nexus-sidebar-redesign">
    @if(auth('customer')->user()->type=='staff')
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
            <span class="balance-amount">{{isset(wallet()->credit)?wallet()->credit:0}}</span>
            <span class="balance-available">({{trans('customer.available')}})</span>
        </div>
    </div>


    <!-- Quick Send -->
    <div class="sidebar-item">
        <a href="{{route('customer.smsbox.compose')}}" class="sidebar-link {{isSidebarActive('customer.compose') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-plus-circle"></i>
            <span class="sidebar-text">{{trans('customer.quick_send')}}</span>
        </a>
    </div>

    <!-- Dashboard -->
    <div class="sidebar-item">
        <a href="{{route('customer.dashboard')}}" class="sidebar-link {{isSidebarActive('customer.dashboard') ? 'active' : ''}}">
            <i class="sidebar-icon fas fa-tachometer-alt"></i>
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
                <i class="sidebar-icon fa fa-bullhorn"></i>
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
                    <i class="sidebar-subicon fa fa-plus" style="color: #3b82f6;"></i>
                    <span class="sidebar-subtext">
                        {{trans('customer.campaign_create')}}
                        <span class="beta-badge">BETA</span>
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

    <!--Dynamic Campaign  -->
    <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.dynamic.campaign','customer.dynamic.campaign.*','customer.dynamic-template.*'])? 'menu-open' : ''}}">
        <a href="#"
            class="nav-link {{isSidebarTrue(['customer.dynamic.campaign','customer.dynamic.campaign.*','customer.dynamic-template.*'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fa fa-bullhorn n-success-c"></i>
            <p>
                {{trans('customer.personalize_campaign')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.dynamic.campaign','customer.dynamic-template.*','customer.dynamic.campaign.*'])? 'block': 'none'}};">
            <li class="nav-item">
                <a href="{{route('customer.dynamic.campaign.create')}}"
                    class="nav-link {{isSidebarActive('customer.dynamic.campaign.create')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.campaign_create')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.dynamic.campaign')}}"
                    class="nav-link {{isSidebarActive('customer.dynamic.campaign')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.campaign_list')}}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{route('customer.dynamic-template.index')}}"
                    class="nav-link {{isSidebarActive('customer.dynamic-template.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.template')}}
                    </p>
                </a>
            </li>


        </ul>
    </li>

    @if(auth('customer')->user()->plan && auth('customer')->user()->plan->is_current == 'yes' && auth('customer')->user()->plan->dlt == 'yes')
    <!--DLT Campaign  -->
    <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.dlt.campaign','customer.dlt.campaign.*','customer.dlt.template','customer.headerid.request'])? 'menu-open' : ''}}">
        <a href="#"
            class="nav-link {{isSidebarTrue(['customer.dlt.campaign','customer.dlt.campaign.*','customer.dlt.template','customer.headerid.request'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fa fa-bullhorn n-danger-c"></i>
            <p>
                {{trans('customer.dlt_campaign')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.dlt.campaign','customer.dynamic-template.*','customer.dlt.campaign.*','customer.dlt.template','customer.headerid.request'])? 'block': 'none'}};">
            <li class="nav-item">
                <a href="{{route('customer.dlt.campaign.create')}}"
                    class="nav-link {{isSidebarActive('customer.dlt.campaign.create')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.campaign_create')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.dlt.campaign')}}"
                    class="nav-link {{isSidebarActive('customer.dlt.campaign')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.campaign_list')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.dlt.template')}}"
                    class="nav-link {{isSidebarActive('customer.dlt.template')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.dlt_template')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.headerid.request')}}"
                    class="nav-link {{isSidebarActive('customer.headerid.request')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.header_id_request')}}
                    </p>
                </a>
            </li>
        </ul>
    </li>
    @endif

    <h6 class="management-header">{{ trans('customer.message_hub') }}</h6>
    <li class="nav-item">
        <a href="{{route('customer.smsbox.overview')}}"
            class="nav-link {{isSidebarActive('customer.smsbox.overview')}}">
            <i class="nav-icon fas fa-envelope n-danger-c"></i>
            <p>
                {{trans('customer.message_overview')}}
            </p>
        </a>
    </li>

    <li  class="nav-item has-treeview d-none  {{isSidebarTrue(['customer.smsbox.*','customer.smsbox.overview'])? 'menu-open' : ''}}">
        <a href="#" class="nav-link {{isSidebarTrue(['customer.smsbox.*','customer.smsbox.overview'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fas fa-envelope n-primary-c"></i>
            <p>
                {{trans('customer.message')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.smsbox.*','customer.smsbox.overview'])? 'block': 'none'}}">

            <li class="nav-item d-none">
                <a href="{{route('customer.smsbox.compose',['type'=>'voice_call'])}}"
                    class="nav-link {{request()->get('type') == 'voice_call'?'active':''}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.sent_using_voice_call')}}
                    </p>
                </a>
            </li>
        </ul>
    </li>

    <!--Senders  -->
    {{-- <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.numbers*','customer.from-group.*','customer.sender-id.*','customer.whatsapp.numbers','customer.groups.*'])? 'menu-open' : ''}}">
        <a href="{{route('customer.campaign.index')}}"
            class="nav-link {{isSidebarTrue(['customer.numbers.*','customer.from-group.*','customer.sender-id.*','customer.whatsapp.numbers','customer.groups.*'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fab fa-telegram n-info-c"></i>
            <p>
                {{trans('customer.senders')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.numbers.*','customer.from-group.*','customer.sender-id.*','customer.whatsapp.numbers','customer.groups.*'])? 'block': 'none'}}">
            <li class="nav-item" id="phone-number">
                <a href="{{route('customer.numbers.phone_numbers')}}"
                    class="nav-link {{isSidebarActive('customer.numbers.phone_numbers')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.phone_number')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.sender-id.index')}}"
                    class="nav-link {{isSidebarActive('customer.sender-id*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.sender_id')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.from-group.index')}}"
                    class="nav-link {{isSidebarActive('customer.from-group.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.from_group')}}
                    </p>
                </a>
            </li>
        </ul>
    </li> --}}

    <!--Chat Box  -->
    <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.chat.index','customer.chat.beta','customer.chat.response'])? 'menu-open' : ''}}">
        <a href="#"
            class="nav-link {{isSidebarTrue(['customer.chat.index','customer.chat.beta','customer.chat.response'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fas fa-sms n-danger-c"></i>
            <p>
                {{trans('customer.chat_box')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>

        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.chat.index','customer.chat.beta','customer.chat.response'])? 'block': 'none'}};">

            <li class="nav-item" style="display: none;">
                <span class="inbox_counter  counter d-none">0</span>
                <a target="_blank" href="{{route('customer.chat.index')}}" class="nav-link {{isSidebarActive('customer.chat.index')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.chat')}}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a target="_blank" href="{{route('customer.chat.beta')}}" class="nav-link {{isSidebarActive('customer.chat.beta')}}">
                    <i class="nav-icon fa fa-angle-double-right text-blue-600"></i>
                    <p>
                        {{trans('customer.chat')}} (Beta)
                        <span class="badge badge-primary badge-sm ml-1">NEW</span>
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{route('customer.chat.response')}}"
                    class="nav-link {{isSidebarActive('customer.chat.response')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.chat_response')}}
                    </p>
                </a>
            </li>
        </ul>
    </li>

    <!--Contacts  -->
    {{-- <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.opt.out.number','customer.group.records','customer.label.*','customer.contacts.*'])? 'menu-open' : ''}}">
        <a href="{{route('customer.contacts.index')}}"
            class="nav-link {{isSidebarTrue(['customer.opt.out.number','customer.group.records','customer.label.*','customer.contacts.*'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fas fa-phone-alt n-warning-c"></i>
            <p>
                {{trans('customer.contacts')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.opt.out.number','customer.group.records','customer.label.*','customer.contacts.*'])? 'block': 'none'}}">
            <li class="nav-item">
                <a href="{{route('customer.contacts.index')}}"
                    class="nav-link {{isSidebarActive('customer.contacts.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.list')}}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{route('customer.group.records')}}"
                    class="nav-link {{isSidebarActive('customer.group.records')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.builder')}}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{route('customer.label.index')}}" class="nav-link {{isSidebarActive('customer.label.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.labels')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.groups.index')}}" class="nav-link {{isSidebarActive('customer.groups.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.groups')}}
                    </p>
                </a>
            </li>
            <li class="nav-item d-none">
                <a href="{{route('customer.opt.out.number')}}"
                    class="nav-link {{isSidebarActive('customer.opt.out.number')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.opt_out_list')}}
                    </p>
                </a>
            </li>

        </ul>

    </li> --}}

    <!--Keyword  -->
    {{-- <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.keywords.*','customer.keyword.group.index'])? 'menu-open' : ''}}">
        <a href="{{route('customer.keywords.index')}}"
            class="nav-link {{isSidebarTrue(['customer.keywords.*','customer.keyword.group.index'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fas fa-file-word n-success-c"></i>
            <p>
                {{trans('customer.keywords')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.keywords.*','customer.keyword.group.index'])? 'block': 'none'}}">
            <li class="nav-item">
                <a href="{{route('customer.keywords.index')}}"
                    class="nav-link {{isSidebarActive('customer.keywords.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.list')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.keyword.group.index')}}"
                    class="nav-link {{isSidebarActive('customer.keyword.group.index')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.keyword_group')}}
                    </p>
                </a>
            </li>

        </ul>

    </li> --}}


    <!--Responder  -->
    <li class="nav-item">
        <a href="{{route('customer.responders.index')}}" class="nav-link {{isSidebarActive('customer.responders.*')}}">
            <i class="nav-icon fa fa-window-maximize n-danger-c"></i>
            <p>
                {{trans('customer.auto_responder')}}
            </p>
        </a>
    </li>
    <!--Work Flow  -->
    <li class="nav-item">
        <a href="{{route('customer.work_flow.index')}}" class="nav-link {{isSidebarActive('customer.work_flow.*')}}">
            <i class="nav-icon fa fa-window-maximize n-warning-c"></i>
            <p>
               SMS {{trans('customer.work_flow')}}
            </p>
        </a>
    </li>

    <!--Response Scripts  -->
    <li class="nav-item">
        <a href="{{route('customer.response.scripts.index')}}" class="nav-link {{isSidebarActive('customer.response.scripts.*')}}">
            <i class="nav-icon fas fa-file-code n-primary-c"></i>
            <p>
                Response Scripts
            </p>
        </a>
    </li>

    <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.keywords.*','customer.keyword.group.index'])? 'menu-open' : ''}}">
        <a href="{{route('customer.keywords.index')}}"
            class="nav-link {{isSidebarTrue(['customer.keywords.*','customer.keyword.group.index'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fas fa-file-word n-success-c"></i>
            <p>
                {{trans('customer.keyword')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.keywords.*','customer.keyword.group.index'])? 'block': 'none'}}">
            <li class="nav-item">
                <a href="{{route('customer.keywords.index')}}"
                    class="nav-link {{isSidebarActive('customer.keywords.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.list')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.keyword.group.index')}}"
                    class="nav-link {{isSidebarActive('customer.keyword.group.index')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.keyword_group')}}
                    </p>
                </a>
            </li>

        </ul>

    </li>


    <h6 class="management-header">{{ trans('customer.sending_config') }}</h6>
    <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.numbers*','customer.from-group.*','customer.sender-id.*','customer.whatsapp.numbers','customer.groups.*'])? 'menu-open' : ''}}">
        <a href="{{route('customer.campaign.index')}}"
            class="nav-link {{isSidebarTrue(['customer.numbers.*','customer.from-group.*','customer.sender-id.*','customer.whatsapp.numbers','customer.groups.*'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fab fa-telegram n-info-c"></i>
            <p>
                {{trans('customer.sender')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.numbers.*','customer.from-group.*','customer.sender-id.*','customer.whatsapp.numbers','customer.groups.*'])? 'block': 'none'}}">
            <li class="nav-item" id="phone-number">
                <a href="{{route('customer.numbers.phone_numbers')}}"
                    class="nav-link {{isSidebarActive('customer.numbers.phone_numbers')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.phone_number')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.sender-id.index')}}"
                    class="nav-link {{isSidebarActive('customer.sender-id*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.sender_id')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.from-group.index')}}"
                    class="nav-link {{isSidebarActive('customer.from-group.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.from_group')}}
                    </p>
                </a>
            </li>
        </ul>
    </li>
    <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.opt.out.number','customer.group.records','customer.label.*','customer.contacts.*'])? 'menu-open' : ''}}">
        <a href="{{route('customer.contacts.index')}}"
            class="nav-link {{isSidebarTrue(['customer.opt.out.number','customer.group.records','customer.label.*','customer.contacts.*'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fas fa-phone-alt n-warning-c"></i>
            <p>
                {{trans('customer.phonebook')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.opt.out.number','customer.group.records','customer.label.*','customer.contacts.*'])? 'block': 'none'}}">
            <li class="nav-item">
                <a href="{{route('customer.contacts.index')}}"
                    class="nav-link {{isSidebarActive('customer.contacts.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.list')}}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{route('customer.group.records')}}"
                    class="nav-link {{isSidebarActive('customer.group.records')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.builder')}}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{route('customer.label.index')}}" class="nav-link {{isSidebarActive('customer.label.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.labels')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.groups.index')}}" class="nav-link {{isSidebarActive('customer.groups.*')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.groups')}}
                    </p>
                </a>
            </li>
            <li class="nav-item d-none">
                <a href="{{route('customer.opt.out.number')}}"
                    class="nav-link {{isSidebarActive('customer.opt.out.number')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('customer.opt_out_list')}}
                    </p>
                </a>
            </li>

        </ul>

    </li>


    <h6 class="management-header">{{ trans('customer.extra') }}</h6>

    <!--Report  -->
    <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.transactions','customer.message.reports'])? 'menu-open' : ''}}">
        <a href="#"
            class="nav-link {{isSidebarTrue(['customer.transactions','customer.message.reports'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fa fa-info n-info-c"></i>
            <p>
                {{trans('customer.report')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.transactions','customer.message.reports'])? 'block': 'none'}};">

            <li class="nav-item">
                <a href="{{route('customer.transactions')}}"
                    class="nav-link {{isSidebarActive('customer.transactions')}}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{trans('customer.transaction')}}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{route('customer.message.reports')}}"
                    class="nav-link {{isSidebarActive('customer.message.reports')}}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{trans('customer.section_messages')}}
                    </p>
                </a>
            </li>


        </ul>
    </li>

    <!--Billing  -->
    <li class="nav-item">
        <a href="{{route('customer.billing.index')}}" class="nav-link {{isSidebarActive('customer.billing.*')}}">
            <i class="nav-icon fas fa-file-invoice-dollar n-primary-c"></i>
            <p>
                {{trans('customer.package')}}
            </p>
        </a>
    </li>


    <li class="nav-item d-none">
        <a href="{{route('customer.staff.index')}}" class="nav-link {{isSidebarActive('customer.staff.*')}}">
            <i class="nav-icon fa fa-user-plus n-warning-c" aria-hidden="true"></i>
            <p>
                {{trans('customer.staff')}}
            </p>
        </a>
    </li>


    <!--Ticket  -->
    <li class="nav-item">
        <a href="{{route('customer.ticket.index')}}" class="nav-link {{isSidebarActive('customer.ticket.index')}}">
            <i class="nav-icon fas fa-question-circle n-success-c"></i>
            <p>
                {{trans('admin.ticket.ticket')}}
            </p>
        </a>
    </li>

    @if(api_availability())
    <li class="nav-item">
        <a href="{{route('customer.authorization.token.create')}}"
            class="nav-link {{isSidebarActive('customer.authorization.token.create')}}">
            <i class="fas fa-laptop-code nav-icon n-info-c"></i>
            <p>
                {{trans('customer.api')}}
            </p>
        </a>
    </li>
    @endif

    <!--Frontend  -->
    @if(auth('customer')->user()->type=='reseller')
    @if(checkModule('landing_page'))
    <li class="nav-item">
        <a href="{{route('customer.template')}}" class="nav-link {{isSidebarActive('customer.template')}}">
            <i class="nav-icon fas fa-laptop n-danger-c"></i>
            <p>
                {{trans('customer.front_end')}}
            </p>
        </a>
    </li>
    @endif
    @endif

    <h6 class="management-header">{{ trans('customer.settings_big') }}</h6>
    <!--Settings  -->
    <li class="nav-item">
        <a href="{{route('customer.settings.index')}}"
            class="nav-link {{request()->get('type') == 'settings'?'':isSidebarActive('customer.settings.*') }}">
            <i class="nav-icon fas fa-cog n-warning-c"></i>
            <p>
                {{trans('customer.settings')}}
            </p>
        </a>
    </li>

    <!--Developer  -->
    {{-- @if(api_availability())
    <li class="nav-item">
        <a href="{{route('customer.authorization.token.create')}}"
            class="nav-link {{isSidebarActive('customer.authorization.token.create')}}">
            <i class="fas fa-laptop-code nav-icon n-info-c"></i>
            <p>
                {{trans('customer.developer')}}
            </p>
        </a>
    </li>
    @endif --}}


    @if(auth('customer')->user()->type=='reseller')

    <li class="nav-header mt-2 ml-2 mr-2 custom-separator"></li>

    <li class="nav-item reseller-sections pl-1 text-muted pt-2">
        <h6>{{trans('customer.reseller_panel')}}</h6>
    </li>


    <!--Reseller Customers  -->
    <li class="nav-item">
        <a href="{{route('customer.reseller-customers.index')}}"
            class="nav-link {{isSidebarActive('customer.reseller-customers.*')}}">
            <i class="nav-icon fa fa-angle-double-right n-primary-c"></i>
            <p>
                {{trans('customer.customer')}}
            </p>
        </a>
    </li>

    <!--Reseller TopUp Request  -->
    <li class="nav-item">
        <span class="topup_counter  counter d-none">0</span>
        <a href="{{route('customer.topup.request')}}" class="nav-link {{isSidebarActive('customer.topup.request')}}">
            <i class="fa fa-angle-double-right nav-icon n-success-c"></i>
            <p>
                {{trans('admin.topup_request')}}
            </p>
        </a>
    </li>

    <!--Reseller Plan  -->
    <li class="nav-item">
        <span class="plan_counter  counter d-none">0</span>
        <a href="{{route('customer.plans.index')}}" class="nav-link {{isSidebarActive('customer.plans.*')}}">
            <i class="nav-icon fa fa-angle-double-right n-info-c"></i>
            <p>
                {{trans('customer.plan')}}
            </p>
        </a>
    </li>

    <!--Reseller Coverage  -->
    <li class="nav-item">
        <span class="plan_counter  counter d-none">0</span>
        <a href="{{route('customer.coverage.index')}}" class="nav-link {{isSidebarActive('customer.coverage.*')}}">
            <i class="nav-icon fa fa-angle-double-right n-warning-c"></i>
            <p>
                {{trans('customer.coverage')}}
            </p>
        </a>
    </li>

    <!--Reseller Customer Reports  -->
    <li
        class="nav-item has-treeview {{isSidebarTrue(['customer.user.message.reports','customer.user.transactions'])? 'menu-open' : ''}}">
        <a href="#"
            class="nav-link {{isSidebarTrue(['customer.user.message.reports','customer.user.transactions'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fa fa-file-invoice n-primary-c"></i>
            <p>
                {{trans('customer.report')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['customer.user.message.reports','customer.user.transactions'])? 'block': 'none'}};">


            <li class="nav-item">
                <a href="{{route('customer.user.transactions')}}"
                    class="nav-link {{isSidebarActive('customer.user.transactions')}}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{trans('customer.transactions')}}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{route('customer.user.message.reports')}}"
                    class="nav-link {{isSidebarActive('customer.user.message.reports')}}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{trans('admin.section_message')}}
                    </p>
                </a>
            </li>

        </ul>
    </li>
    @endif
    @endif
</ul>
