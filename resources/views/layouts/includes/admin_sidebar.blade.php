<ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
    <!-- Add icons to the links using the .nav-icon class
         with font-awesome or any other icon font library -->
    <!--Dashboard  -->
    <li class="nav-item">
        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ isSidebarActive('admin.dashboard') }}">
            <i class="nav-icon fas fa-tachometer-alt n-primary-c"></i>
            <p>
                {{ trans('admin.statistics') }}
            </p>
        </a>
    </li>
    <li class="nav-item has-treeview {{ isSidebarTrue(['admin.reports', 'admin.transactions','admin.message.reports']) ? 'menu-open' : '' }}">
        <a href="#"
            class="nav-link {{ isSidebarTrue(['admin.reports', 'admin.transactions','admin.message.reports']) ? 'active nav-link-active' : '' }}">
            <i class="nav-icon fa fa-info n-danger-c"></i>
            <p>
                {{ trans('admin.report') }}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{ isSidebarTrue(['admin.reports', 'admin.transactions','admin.message.reports']) ? 'block' : 'none' }};">


            <li class="nav-item">
                <a href="{{ route('admin.transactions') }}"
                    class="nav-link {{ isSidebarActive('admin.transactions') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.transactions') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.message.reports') }}"
                    class="nav-link {{ isSidebarActive('admin.message.reports') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.section_message') }}
                    </p>
                </a>
            </li>

        </ul>
    </li>
    <h6 class="management-header">{{ trans('admin.user_management') }}</h6>

    <li class="nav-item">
        <a href="{{ route('admin.customers.index') }}" class="nav-link {{ isSidebarActive('admin.customers.index') }}">
            <i class="nav-icon fas fa-user-plus n-success-c"></i>
            <p>
                {{ trans('admin.customers.customer') }}
            </p>
        </a>
    </li>


    @if (get_settings('reseller_status') == 'enable')
    <li
        class="nav-item has-treeview pt-2 {{ isSidebarTrue(['admin.reseller', 'admin.became.seller.list']) ? 'menu-open' : '' }}">
        <a href="#"
            class="nav-link {{ isSidebarTrue([ 'admin.reseller', 'admin.became.seller.list']) ? 'active nav-link-active' : '' }}">
            <i class="nav-icon fa fa-user-secret nav-icon n-warning-c"></i>
            <p>
                {{ trans('admin.reseller') }}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{ isSidebarTrue(['admin.reseller', 'admin.became.seller.list']) ? 'block' : 'none' }};">
                <li class="nav-item">
                    <a href="{{ route('admin.reseller') }}" class="nav-link {{ isSidebarActive('admin.reseller') }}">
                        <i class="nav-icon fa fa-angle-double-right"></i>
                        <p>
                            {{ trans('admin.page.list') }}
                        </p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.became.seller.list') }}" class="nav-link {{ isSidebarActive('admin.became.seller.list') }}">
                        <i class="nav-icon fa fa-angle-double-right"></i>
                        <p>
                            {{ trans('admin.reseller_verification') }}
                        </p>
                    </a>
                </li>
        </ul>
    </li>
    @endif

    <h6 class="management-header">{{ trans('admin.business_management') }}</h6>
    <li
        class="nav-item has-treeview {{ isSidebarTrue(['admin.settings.otp.index', 'admin.gateway.*', 'admin.sender-id.*', 'admin.numbers.*', 'admin.whatsapp-number.*', 'admin.customer.assign.senderid','admin.sender.headerid']) ? 'menu-open' : '' }}">
        <a href="#"
            class="nav-link {{ isSidebarTrue(['admin.settings.otp.index', 'admin.gateway.*', 'admin.sender-id.*', 'admin.numbers.*', 'admin.whatsapp-number.*', 'admin.customer.assign.senderid','admin.sender.headerid']) ? 'active nav-link-active' : '' }}">

            <i class="nav-icon fas fa-sms n-warning-c"></i>
            <p>
                {{ trans('admin.sender') }}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview "
            style="display: {{ isSidebarTrue(['admin.settings.otp.index', 'admin.gateway.*', 'admin.numbers.*', 'admin.whatsapp-number*', 'admin.sender-id.*', 'admin.customer.assign.senderid','admin.sender.headerid']) ? 'block' : 'none' }};">
            <li class="nav-item">
                <a href="{{ route('admin.gateway.index') }}"
                    class="nav-link {{ isSidebarActive('admin.gateway.*') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        SMS {{ trans('admin.gateway') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <span class="masking_counter  counter d-none">0</span>
                <a href="{{ route('admin.sender-id.index') }}"
                    class="nav-link {{ isSidebarActive('admin.sender-id*') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.sender_id') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <span class="non_masking_counter  counter d-none">0</span>
                <a href="{{ route('admin.numbers.index') }}"
                    class="nav-link {{ isSidebarActive('admin.numbers.*') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        Customer Numbers
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.numbers.billing.reconciliation') }}"
                    class="nav-link {{ isSidebarActive('admin.numbers.billing.reconciliation') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        Billing Reconciliation
                    </p>
                </a>
            </li>

            {{-- Enhanced Analytics route temporarily disabled
            <li class="nav-item">
                <a href="{{ route('admin.analytics.dashboard') }}"
                    class="nav-link {{ isSidebarActive('admin.analytics.*') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        Enhanced Analytics
                    </p>
                </a>
            </li>
            --}}

            <li class="nav-item">
                <a href="{{ route('admin.settings.otp.index') }}"
                    class="nav-link {{ isSidebarActive('admin.settings.otp.index') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.otp_setting') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.customer.assign.senderid') }}"
                    class="nav-link {{ isSidebarActive('admin.customer.assign.senderid') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.assign_sender_id') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <span class="masking_counter_headerId  counter d-none">0</span>
                <a href="{{ route('admin.sender.headerid') }}"
                    class="nav-link {{ isSidebarActive('admin.sender.headerid') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.header_id_dlt') }}
                    </p>
                </a>
            </li>
        </ul>
    </li>
    <li class="nav-item has-treeview {{ isSidebarTrue(['admin.plans.*', 'admin.coverage.*']) ? 'menu-open' : '' }}">
        <a href="#"
            class="nav-link {{ isSidebarTrue(['admin.plans.*', 'admin.coverage.*']) ? 'active nav-link-active' : '' }}">
            <i class="nav-icon  fas fa-file-signature n-info-c"></i>
            <p>
                {{ trans('admin.package') }}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{ isSidebarTrue(['admin.plans.*', 'admin.coverage.*']) ? 'block' : 'none' }};">

            <li class="nav-item">
                <a href="{{ route('admin.plans.create') }}"
                    class="nav-link {{ isSidebarActive('admin.plans.create') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.create') }}
                    </p>
                </a>
            </li>


            <li class="nav-item">
                <a href="{{ route('admin.plans.index') }}"
                    class="nav-link {{ isSidebarActive('admin.plans.index') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.plan_list') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.coverage.index') }}"
                    class="nav-link {{ isSidebarActive('admin.coverage.*') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.coverage') }}
                    </p>
                </a>
            </li>

        </ul>
    </li>
    <li class="nav-item">
        <span class="topup_counter  counter d-none">0</span>
        <a href="{{ route('admin.topup.request') }}" class="nav-link {{ isSidebarActive('admin.topup.request') }}">
            <i class="fa fa-yin-yang nav-icon n-success-c"></i>
            <p>
                {{ trans('admin.topup_request') }}
            </p>
        </a>
    </li>
    @if (get_settings('reseller_status') == 'enable')
        <li class="nav-item">
            <span class="domain_counter  counter d-none">0</span>
            <a href="{{ route('admin.domain.request') }}"
                class="nav-link {{ isSidebarActive('admin.domain.request') }}">
                <i class="nav-icon fab fa-internet-explorer n-primary-c"></i>
                <p>
                    {{ trans('admin.domain') }}
                </p>
            </a>
        </li>
    @endif
    <!--User Management -->
    {{-- <li class="nav-item has-treeview pt-2 {{isSidebarTrue(['admin.customers.index','admin.reseller', 'admin.master.reseller'])? 'menu-open' : ''}}">
        <a href="#" class="nav-link {{isSidebarTrue(['admin.customers.index','admin.reseller', 'admin.master.reseller'])? 'active nav-link-active' : ''}}">
            <i class="nav-icon fas fa-user-plus n-success-c"></i>
            <p>
                {{trans('admin.users')}}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{isSidebarTrue(['admin.customers.index','admin.reseller', 'admin.master.reseller'])? 'block': 'none'}};">
            <li class="nav-item">
                <a href="{{route('admin.customers.index')}}" class="nav-link {{isSidebarActive('admin.customers.index')}}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{trans('customer.customers')}}
                    </p>
                </a>
            </li>


            @if (get_settings('reseller_status') == 'enable')
            <li class="nav-item">
                <a href="{{route('admin.reseller')}}" class="nav-link {{isSidebarActive('admin.reseller')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('admin.reseller')}}
                    </p>
                </a>
            </li>

            <li class="nav-item d-none">
                <a href="{{route('admin.master.reseller')}}" class="nav-link {{isSidebarActive('admin.master.reseller')}}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{trans('admin.master_reseller')}}
                    </p>
                </a>
            </li>
            @endif
        </ul>
    </li> --}}

    <!--Reports  -->
    {{-- <li class="nav-item has-treeview {{ isSidebarTrue(['admin.reports', 'admin.transactions']) ? 'menu-open' : '' }}">
        <a href="#"
            class="nav-link {{ isSidebarTrue(['admin.reports', 'admin.transactions']) ? 'active nav-link-active' : '' }}">
            <i class="nav-icon fa fa-info n-danger-c"></i>
            <p>
                {{ trans('admin.reports') }}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{ isSidebarTrue(['admin.reports', 'admin.transactions']) ? 'block' : 'none' }};">


            <li class="nav-item">
                <a href="{{ route('admin.transactions') }}"
                    class="nav-link {{ isSidebarActive('admin.transactions') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.transactions') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.message.reports') }}"
                    class="nav-link {{ isSidebarActive('admin.message.reports') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.section_message') }}
                    </p>
                </a>
            </li>

        </ul>
    </li> --}}

    <!--Senders  -->
    {{-- <li
        class="nav-item has-treeview {{ isSidebarTrue(['admin.settings.otp.index', 'admin.gateway.*', 'admin.sender-id.*', 'admin.numbers.*', 'admin.whatsapp-number.*', 'admin.customer.assign.senderid']) ? 'menu-open' : '' }}">
        <a href="#"
            class="nav-link {{ isSidebarTrue(['admin.settings.otp.index', 'admin.gateway.*', 'admin.sender-id.*', 'admin.numbers.*', 'admin.whatsapp-number.*', 'admin.customer.assign.senderid']) ? 'active nav-link-active' : '' }}">

            <i class="nav-icon fas fa-sms n-warning-c"></i>
            <p>
                {{ trans('admin.senders') }}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview "
            style="display: {{ isSidebarTrue(['admin.settings.otp.index', 'admin.gateway.*', 'admin.numbers.*', 'admin.whatsapp-number*', 'admin.sender-id.*', 'admin.customer.assign.senderid']) ? 'block' : 'none' }};">
            <li class="nav-item">
                <a href="{{ route('admin.gateway.index') }}"
                    class="nav-link {{ isSidebarActive('admin.gateway.*') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.gateway') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <span class="masking_counter  counter d-none">0</span>
                <a href="{{ route('admin.sender-id.index') }}"
                    class="nav-link {{ isSidebarActive('admin.sender-id*') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.sender_id') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <span class="masking_counter_headerId  counter d-none">0</span>
                <a href="{{ route('admin.sender.headerid') }}"
                    class="nav-link {{ isSidebarActive('admin.sender-id*') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.header_id_dlt') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <span class="non_masking_counter  counter d-none">0</span>
                <a href="{{ route('admin.numbers.index') }}"
                    class="nav-link {{ isSidebarActive('admin.numbers.*') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.phone_number') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.settings.otp.index') }}"
                    class="nav-link {{ isSidebarActive('admin.settings.otp.index') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.otp_setting') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.customer.assign.senderid') }}"
                    class="nav-link {{ isSidebarActive('admin.customer.assign.senderid') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.assign_sender_id') }}
                    </p>
                </a>
            </li>
        </ul>
    </li> --}}

    <!--TopUp  -->
    {{-- <li class="nav-item">
        <span class="topup_counter  counter d-none">0</span>
        <a href="{{ route('admin.topup.request') }}" class="nav-link {{ isSidebarActive('admin.topup.request') }}">
            <i class="fa fa-yin-yang nav-icon n-success-c"></i>
            <p>
                {{ trans('admin.topup_request') }}
            </p>
        </a>
    </li> --}}

    <!--Plans  -->
    {{-- <li class="nav-item has-treeview {{ isSidebarTrue(['admin.plans.*', 'admin.coverage.*']) ? 'menu-open' : '' }}">
        <a href="#"
            class="nav-link {{ isSidebarTrue(['admin.plans.*', 'admin.coverage.*']) ? 'active nav-link-active' : '' }}">
            <i class="nav-icon  fas fa-file-signature n-info-c"></i>
            <p>
                {{ trans('admin.plan') }}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{ isSidebarTrue(['admin.plans.index', 'admin.coverage.*']) ? 'block' : 'none' }};">

            <li class="nav-item">
                <a href="{{ route('admin.plans.create') }}"
                    class="nav-link {{ isSidebarActive('admin.plans.create') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.create') }}
                    </p>
                </a>
            </li>


            <li class="nav-item">
                <a href="{{ route('admin.plans.index') }}"
                    class="nav-link {{ isSidebarActive('admin.plans.index') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.plan_list') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.coverage.index') }}"
                    class="nav-link {{ isSidebarActive('admin.coverage.*') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.coverage') }}
                    </p>
                </a>
            </li>

        </ul>
    </li> --}}

    <!--Reseller Verification  -->
    {{-- @if (get_settings('reseller_status') == 'enable')
        <li class="nav-item">
            <span class="verification_counter  counter d-none">0</span>
            <a href="{{ route('admin.became.seller.list') }}"
                class="nav-link {{ isSidebarActive('admin.became.seller.list') }}">
                <i class="fa fa-user-secret nav-icon n-warning-c" aria-hidden="true"></i>
                <p>
                    {{ trans('admin.reseller_verification') }}
                </p>
            </a>
        </li>
    @endif --}}


    <!--Domain  -->
    {{-- @if (get_settings('reseller_status') == 'enable')
        <li class="nav-item">
            <span class="domain_counter  counter d-none">0</span>
            <a href="{{ route('admin.domain.request') }}"
                class="nav-link {{ isSidebarActive('admin.domain.request') }}">
                <i class="nav-icon fab fa-internet-explorer n-primary-c"></i>
                <p>
                    {{ trans('admin.domain') }}
                </p>
            </a>
        </li>
    @endif --}}

    <h6 class="management-header">{{ trans('admin.extra') }}</h6>
    <!--Ticket  -->
    <li class="nav-item">
        <span class="ticket_counter  counter d-none">0</span>
        <a href="{{ route('admin.ticket.index') }}" class="nav-link {{ isSidebarActive('admin.ticket*') }}">
            <i class="nav-icon fas fa-exclamation-triangle n-info-c"></i>
            <p>
                {{ trans('admin.ticket.ticket') }}
            </p>
        </a>
    </li>


    <!--Notice  -->
    <li class="nav-item">
        <a href="{{ route('admin.notice.index') }}" class="nav-link {{ isSidebarActive('admin.notice.index') }}">
            <i class="nav-icon fa fa-info-circle n-success-c"></i>
            <p>
                {{ trans('admin.notices') }}
            </p>
        </a>
    </li>

    <!--DB Backup  -->
    <li class="nav-item">
        <a href="{{ route('admin.db.backup') }}" class="nav-link {{ isSidebarActive('admin.db.backup') }}">
            <i class="nav-icon fas fa-database n-danger-c"></i>
            <p>
                {{ trans('admin.db_backup') }}
            </p>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('admin.subscribe.index') }}"
            class="nav-link {{ isSidebarActive('admin.subscribe.index') }}">
            <i class="nav-icon fa fa-bell n-primary-c"></i>
            <p>
                {{ trans('admin.newsletter') }}
            </p>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('admin.user.message.index') }}"
            class="nav-link {{ isSidebarActive('admin.user.message.index') }}">
            <i class="nav-icon fa fa-comment n-primary-c"></i>
            <p>
                {{ trans('admin.section_message') }}
            </p>
        </a>
    </li>

    <h6 class="management-header">{{ trans('admin.settings_big') }}</h6>
    <!--Application Settings  -->
    <li class="nav-item">
        <a href="{{ route('admin.settings.index') }}"
            class="nav-link {{ isSidebarActive('admin.settings.index') }}">
            <i class="nav-icon fas fa-cog n-primary-c"></i>
            <p>
                {{ trans('admin.application_setting') }}
            </p>
        </a>
    </li>

    <!--Site Settings  -->
    <li
        class="nav-item has-treeview {{ isSidebarTrue(['admin.faq.*', 'admin.page.*', 'admin.template', 'admin.theme.customize']) ? 'menu-open' : '' }}">
        <a href="#"
            class="nav-link {{ isSidebarTrue(['admin.faq.*', 'admin.theme.customize', 'admin.page.*', 'admin.template', 'admin.theme.customize']) ? 'active nav-link-active' : '' }}">
            <i class="nav-icon fas fa-cogs n-danger-c"></i>
            <p>
                {{ trans('admin.site_settings') }}
                <i class="right fas fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview"
            style="display: {{ isSidebarTrue(['admin.faq*', 'admin.page.*', 'admin.theme.customize', 'admin.template']) ? 'block' : 'none' }};">
            <li class="nav-item">
                <a href="{{ route('admin.template') }}" class="nav-link {{ isSidebarActive('admin.template') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.template') }}
                    </p>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.theme.customize') }}"
                    class="nav-link {{ isSidebarActive('admin.theme.customize') }}">
                    <i class="fa fa-angle-double-right nav-icon"></i>
                    <p>
                        {{ trans('admin.customize_theme') }}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.faq.index') }}" class="nav-link {{ isSidebarActive('admin.faq*') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.faq') }}
                    </p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.page.index') }}" class="nav-link {{ isSidebarActive('admin.page*') }}">
                    <i class="nav-icon fa fa-angle-double-right"></i>
                    <p>
                        {{ trans('admin.page.page') }}
                    </p>
                </a>
            </li>


        </ul>
    </li>


    <li class="nav-item d-none">
        <a href="{{ route('admin.addon.index') }}" class="nav-link {{ isSidebarActive('admin.addon*') }}">
            <i class="nav-icon fas fa-boxes n-success-c"></i>
            <p>
                {{ trans('admin.addon.addon') }}
            </p>
        </a>
    </li>
</ul>
