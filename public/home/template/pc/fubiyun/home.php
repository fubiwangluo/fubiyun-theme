<link rel="stylesheet" href="/{$template_catalog_home}/template/{$themes_home}/css/home.css">
</head>

<body>
  <!-- mounted之前显示 -->
  <div id="mainLoading">
    <div class="ddr ddr1"></div>
    <div class="ddr ddr2"></div>
    <div class="ddr ddr3"></div>
    <div class="ddr ddr4"></div>
    <div class="ddr ddr5"></div>
  </div>
  <div class="template">
    <el-container>
      <aside-menu></aside-menu>
      <el-container>
        <top-menu></top-menu>
        <el-main class="home-main">
          <!-- ==================== 自己的东西 ==================== -->
          <div class="fb-home">
            <div class="fb-home-main">

              <!-- ---------- 欢迎横幅 ---------- -->
              <section class="fb-hero" v-loading="nameLoading">
                <svg class="fb-hero-bg" viewBox="0 0 1200 220" preserveAspectRatio="none" aria-hidden="true">
                  <defs>
                    <linearGradient id="fbHeroGrad" x1="0" y1="0" x2="1" y2="1">
                      <stop offset="0%" stop-color="#1677FF"/>
                      <stop offset="55%" stop-color="#3f8dff"/>
                      <stop offset="100%" stop-color="#5aa9ff"/>
                    </linearGradient>
                    <linearGradient id="fbWave" x1="0" y1="0" x2="1" y2="0">
                      <stop offset="0%" stop-color="#ffffff" stop-opacity=".22"/>
                      <stop offset="100%" stop-color="#ffffff" stop-opacity=".06"/>
                    </linearGradient>
                  </defs>
                  <rect width="1200" height="220" fill="url(#fbHeroGrad)"/>
                  <!-- 缓慢横移的波浪 -->
                  <g>
                    <path fill="url(#fbWave)"
                      d="M-200 150 C 0 110 120 190 300 150 C 480 110 600 190 780 150 C 960 110 1080 190 1260 150 L1260 220 L-200 220 Z">
                      <animateTransform attributeName="transform" type="translate" values="0 0; 120 0; 0 0" dur="14s" repeatCount="indefinite"/>
                    </path>
                    <path fill="#ffffff" fill-opacity=".10"
                      d="M-200 178 C 0 145 140 215 320 178 C 500 141 640 215 820 178 C 1000 141 1120 215 1300 178 L1300 220 L-200 220 Z">
                      <animateTransform attributeName="transform" type="translate" values="0 0; -100 0; 0 0" dur="18s" repeatCount="indefinite"/>
                    </path>
                  </g>
                  <!-- 漂浮的小圆点 -->
                  <g fill="#ffffff" fill-opacity=".5">
                    <circle cx="980" cy="52" r="4">
                      <animate attributeName="cy" values="52;40;52" dur="5s" repeatCount="indefinite"/>
                      <animate attributeName="fill-opacity" values=".2;.65;.2" dur="5s" repeatCount="indefinite"/>
                    </circle>
                    <circle cx="1060" cy="98" r="6">
                      <animate attributeName="cy" values="98;82;98" dur="7s" repeatCount="indefinite"/>
                      <animate attributeName="fill-opacity" values=".15;.5;.15" dur="7s" repeatCount="indefinite"/>
                    </circle>
                    <circle cx="880" cy="120" r="3">
                      <animate attributeName="cy" values="120;108;120" dur="6s" repeatCount="indefinite"/>
                      <animate attributeName="fill-opacity" values=".25;.6;.25" dur="6s" repeatCount="indefinite"/>
                    </circle>
                  </g>
                </svg>

                <div class="fb-hero-inner">
                  <div class="fb-avatar" ref="headBoxRef" @click="goUser">{{account.firstName}}</div>
                  <div class="fb-hero-text">
                    <p class="fb-hello" :title="account.username">
                      {{lang.index_hello}}，{{account.username}}
                      <span v-if="idcsmart_client_level.id" class="fb-level" :style="{'color':idcsmart_client_level.background_color}"
                        @click="handleLevelClick">({{idcsmart_client_level.name}})</span>
                    </p>
                    <p class="fb-uid">ID：<span>{{account.id}}</span></p>
                  </div>
                </div>

                <div class="fb-hero-meta">
                  <span class="fb-chip">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7"
                      stroke-linecap="round" stroke-linejoin="round">
                      <rect x="2.5" y="4.5" width="19" height="15" rx="3"/>
                      <path d="M3.5 7l7.6 5.4a1.6 1.6 0 0 0 1.8 0L20.5 7"/>
                    </svg>
                    <em>{{lang.index_email}}</em>{{account.email ? account.email : '--'}}
                  </span>
                  <span class="fb-chip">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7"
                      stroke-linecap="round" stroke-linejoin="round">
                      <path d="M6.5 3.5h3l1.5 4-2 1.4a12 12 0 0 0 5.6 5.6l1.4-2 4 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.5 5.7a2 2 0 0 1 2-2.2z"/>
                    </svg>
                    <em>{{lang.index_tel}}</em>{{account.phone ? account.phone : '--'}}
                  </span>
                  <span class="fb-chip fb-chip-link" v-plugin="'IdcsmartCertification'"
                    v-if="certificationObj.certification_open === 1" @click="handelAttestation">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7"
                      stroke-linecap="round" stroke-linejoin="round">
                      <path d="M12 3l7 3v5.5c0 4.3-2.9 7.7-7 9-4.1-1.3-7-4.7-7-9V6l7-3z"/>
                      <path d="M9 12l2.2 2.2L15.5 10"/>
                    </svg>
                    <template v-if="certificationObj.is_certification">
                      {{certificationObj.company.status === 1 ? certificationObj.company.card_name : certificationObj.person.card_name}}
                    </template>
                    <template v-else>{{lang.index_goAttestation}}</template>
                  </span>
                </div>

                <!-- 右侧插画：云 + 机架，指示灯闪烁 -->
                <svg class="fb-hero-illus" viewBox="0 0 220 150" aria-hidden="true">
                  <path d="M62 78C50 78 40 68 40 56c0-11 8-20 19-21 3-13 14-22 27-22 15 0 27 11 29 25 11 2 19 11 19 21 0 11-9 19-20 19H62z"
                    fill="#ffffff" fill-opacity=".16"/>
                  <g class="fb-illus-float">
                    <rect x="46" y="86" width="128" height="18" rx="5" fill="#ffffff" fill-opacity=".26"/>
                    <rect x="46" y="110" width="128" height="18" rx="5" fill="#ffffff" fill-opacity=".18"/>
                    <circle cx="62" cy="95" r="3" fill="#8affc4">
                      <animate attributeName="opacity" values="1;.2;1" dur="2.1s" repeatCount="indefinite"/>
                    </circle>
                    <circle cx="62" cy="119" r="3" fill="#8affc4">
                      <animate attributeName="opacity" values=".25;1;.25" dur="2.7s" repeatCount="indefinite"/>
                    </circle>
                    <rect x="76" y="93" width="72" height="4" rx="2" fill="#ffffff" fill-opacity=".5"/>
                    <rect x="76" y="117" width="52" height="4" rx="2" fill="#ffffff" fill-opacity=".4"/>
                  </g>
                </svg>
              </section>

              <!-- ---------- 快捷入口 ---------- -->
              <section class="fb-card fb-quick">
                <div class="fb-card-hd">
                  <h3 class="fb-card-title">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9"
                      stroke-linecap="round" stroke-linejoin="round">
                      <path d="M13 2.5L5 13h5.5L10 21.5 19 11h-5.7z"/>
                    </svg>
                    {{lang.index_text38}}
                  </h3>
                </div>
                <div class="fb-quick-list">
                  <button class="fb-quick-item" v-if="commonData.recharge_open == 1" @click="showCz">
                    <span class="fb-quick-ico fb-q1">
                      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2.5" y="5.5" width="19" height="13" rx="3"/>
                        <path d="M2.5 10h19"/>
                        <path d="M6.5 14.5h4"/>
                      </svg>
                    </span>
                    <span class="fb-quick-label">{{lang.index_text2}}</span>
                  </button>
                  <button class="fb-quick-item" @click="goGoodsList">
                    <span class="fb-quick-ico fb-q2">
                      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3.5" width="18" height="7" rx="2"/>
                        <rect x="3" y="13.5" width="18" height="7" rx="2"/>
                        <path d="M7 7h.01M7 17h.01M11 7h6M11 17h6"/>
                      </svg>
                    </span>
                    <span class="fb-quick-label">{{lang.index_text16}}</span>
                  </button>
                  <button class="fb-quick-item" @click="goProductList()">
                    <span class="fb-quick-ico fb-q3">
                      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3.5 7.5L12 3l8.5 4.5v9L12 21l-8.5-4.5z"/>
                        <path d="M3.5 7.5L12 12l8.5-4.5M12 12v9"/>
                      </svg>
                    </span>
                    <span class="fb-quick-label">{{lang.index_text9}}</span>
                  </button>
                  <button class="fb-quick-item" @click="goWorkPage">
                    <span class="fb-quick-ico fb-q4">
                      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.5 12.6c0 3.9-3.8 7-8.5 7a10 10 0 0 1-2.6-.34L4.5 21l1.3-3.4A6.6 6.6 0 0 1 3.5 12.6c0-3.9 3.8-7 8.5-7s8.5 3.1 8.5 7z"/>
                        <path d="M9 12h.01M12.5 12h.01M16 12h.01"/>
                      </svg>
                    </span>
                    <span class="fb-quick-label">{{lang.index_text22}}</span>
                  </button>
                </div>
              </section>

              <!-- ---------- 概览卡片 ---------- -->
              <section class="fb-stats" v-loading="nameLoading">
                <!-- 可用余额 -->
                <div class="fb-stat fb-stat-balance" v-if="commonData.recharge_open == 1 || true">
                  <div class="fb-stat-hd">
                    <span class="fb-stat-label">{{lang.index_text3}}</span>
                    <button class="fb-recharge" v-if="commonData.recharge_open == 1" @click="showCz">{{lang.index_text2}}</button>
                  </div>
                  <div class="fb-stat-value fb-balance-value">
                    <span class="fb-cur">{{commonData.currency_prefix}}</span>{{account.credit}}
                    <span class="fb-recharge-text" v-if="commonData.recharge_open == 1 && coinRecharge.length > 0"
                      @click="showCz">{{lang.index_text35}}</span>
                  </div>
                  <div class="fb-stat-foot">
                    <span class="fb-remind" v-if="commonData.balance_notice_show == 1" @click="setAccoutCredit">
                      <i class="fb-switch" :class="{'is-on': account.credit_remind === 1}"></i>
                      <em>{{lang.coin_text66}}</em>
                    </span>
                    <span class="fb-voucher" v-if="voucherList.length > 0">
                      {{lang.index_text24}}
                      <a href="/finance.htm?tab=4" target="_blank">{{lang.index_text25}}</a>
                    </span>
                  </div>
                  <svg class="fb-coin" viewBox="0 0 64 64" aria-hidden="true">
                    <circle cx="32" cy="32" r="20" fill="#fff" fill-opacity=".14"/>
                    <circle cx="32" cy="32" r="14" fill="none" stroke="#fff" stroke-opacity=".5" stroke-width="2" stroke-dasharray="6 5">
                      <animateTransform attributeName="transform" type="rotate" from="0 32 32" to="360 32 32" dur="16s" repeatCount="indefinite"/>
                    </circle>
                    <path d="M32 22v20M26 27h11a4 4 0 0 1 0 8h-11M26 27a4 4 0 0 1 0-8h11" fill="none" stroke="#fff" stroke-opacity=".72"
                      stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </div>

                <!-- 已激活产品（环形进度） -->
                <div class="fb-stat fb-stat-ring">
                  <div class="fb-ring-wrap">
                    <svg class="fb-ring" viewBox="0 0 36 36" aria-hidden="true">
                      <circle class="fb-ring-track" cx="18" cy="18" r="15.9155" fill="none" stroke="#e8eefb" stroke-width="4"/>
                      <circle class="fb-ring-val" cx="18" cy="18" r="15.9155" fill="none" stroke="#1677FF" stroke-width="4"
                        stroke-linecap="round"
                        :stroke-dasharray="(account.host_num ? (account.host_active_num / account.host_num * 100) : 0) + ' 100'"/>
                    </svg>
                    <div class="fb-ring-txt">
                      <b>{{account.host_active_num}}</b><i>/{{account.host_num}}</i>
                    </div>
                  </div>
                  <div class="fb-stat-body">
                    <span class="fb-stat-label">{{lang.index_text6}}</span>
                    <span class="fb-stat-sub">{{lang.index_text7}} {{account.host_num}}</span>
                    <span class="fb-hint">{{lang.index_text37}}</span>
                  </div>
                </div>

                <!-- 未支付订单 -->
                <div class="fb-stat fb-stat-click fb-stat-row" @click="goOrderList('Unpaid')">
                  <div class="fb-stat-ico fb-ico-order">
                    <svg viewBox="0 0 32 32" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.9"
                      stroke-linecap="round" stroke-linejoin="round">
                      <path d="M8 4.5h11l5 5v18H8z"/>
                      <path d="M19 4.5v5h5"/>
                      <path class="fb-ico-line" d="M12 15h8M12 19h8M12 23h5"/>
                    </svg>
                    <i class="fb-dot-pulse" v-if="account.unpaid_order > 0"></i>
                  </div>
                  <div class="fb-stat-inline">
                    <span class="fb-stat-label">{{lang.index_text8}}</span>
                    <span class="fb-stat-value">{{account.unpaid_order}}</span>
                  </div>
                </div>

                <!-- 即将到期 -->
                <div class="fb-stat fb-stat-click fb-stat-row" :class="{'is-warn': account.expiring_count > 0}" @click="goProductList()">
                  <div class="fb-stat-ico fb-ico-clock">
                    <svg viewBox="0 0 32 32" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.9"
                      stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="16" cy="17" r="10.5"/>
                      <path d="M16 11.5V17l4 2.5"/>
                      <path d="M12 3.5h8"/>
                    </svg>
                    <i class="fb-dot-pulse" v-if="account.expiring_count > 0"></i>
                  </div>
                  <div class="fb-stat-inline">
                    <span class="fb-stat-label">{{lang.index_text36}}</span>
                    <span class="fb-stat-value">{{account.expiring_count}}</span>
                  </div>
                </div>

                <!-- 本月消费 -->
                <div class="fb-stat">
                  <div class="fb-stat-hd">
                    <span class="fb-stat-label">{{lang.index_text4}}</span>
                    <span class="fb-trend" :class="Number(account.this_month_consume_percent) >= 0 ? 'is-up' : 'is-down'">
                      <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.6"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path v-if="Number(account.this_month_consume_percent) >= 0" d="M6 15l6-6 6 6"/>
                        <path v-else d="M6 9l6 6 6-6"/>
                      </svg>
                      {{Number(account.this_month_consume_percent)}}%
                    </span>
                  </div>
                  <div class="fb-stat-value">
                    <span class="fb-cur">{{commonData.currency_prefix}}</span>{{account.this_month_consume}}
                  </div>
                </div>

                <!-- 总消费 -->
                <div class="fb-stat">
                  <div class="fb-stat-hd">
                    <span class="fb-stat-label">{{lang.index_text5}}</span>
                    <span class="fb-stat-note" v-if="Number(account.consume) > 0">
                      {{lang.index_text39}} {{Number(percentage).toFixed(1)}}%
                    </span>
                  </div>
                  <div class="fb-stat-value">
                    <span class="fb-cur">{{commonData.currency_prefix}}</span>{{account.consume}}
                  </div>
                  <!-- 本月占比：贴着卡片底边的进度线，不额外占一行 -->
                  <div class="fb-ratio" v-if="Number(account.consume) > 0">
                    <span class="fb-ratio-bar"
                      :style="{ width: (Number(percentage) > 100 ? 100 : Number(percentage)) + '%' }"></span>
                  </div>
                </div>

                <!-- 积分 -->
                <div class="fb-stat" v-plugin="'Coin'" v-if="coinData.name">
                  <div class="fb-stat-hd">
                    <span class="fb-stat-label">
                      {{coinData.name}}
                      <el-tooltip effect="dark" placement="top" v-if="coinData.coin_description_open == 1">
                        <div slot="content" v-html="coinData.coin_description"></div>
                        <span class="fb-tip">?</span>
                      </el-tooltip>
                    </span>
                    <a href="/finance.htm?tab=7" target="_blank" class="fb-more">{{lang.index_text34}}</a>
                  </div>
                  <div class="fb-stat-value">
                    <span class="fb-cur">{{commonData.currency_prefix}}</span>{{coinData.leave_amount}}
                  </div>
                </div>

                <!-- 信用额度 -->
                <template v-if="isShowCredit && creditData.status">
                  <div class="fb-stat">
                    <div class="fb-stat-hd">
                      <span class="fb-stat-label">{{lang.finance_text42}}</span>
                      <span class="fb-tag" v-if="creditData.status === 'Expired'">{{lang.finance_text93}}</span>
                      <span class="fb-tag" v-else-if="creditData.status === 'Overdue'">{{lang.finance_text94}}</span>
                      <span class="fb-tag" v-else-if="creditData.status === 'Active'">{{lang.finance_text95}}</span>
                      <span class="fb-tag" v-else-if="creditData.status === 'Suspended'">{{lang.finance_text96}}</span>
                    </div>
                    <div class="fb-stat-value">
                      <span class="fb-cur">{{commonData.currency_prefix}}</span>{{creditData.account?.status === 'Repaid' ? '0.00' : creditData.account?.amount}}
                    </div>
                    <div class="fb-stat-sub">{{lang.finance_text38}}：{{commonData.currency_prefix}}{{creditData.remaining_amount}}</div>
                  </div>
                </template>
              </section>

              <!-- ---------- 我的产品 ---------- -->
              <section class="fb-card">
                <div class="fb-card-hd">
                  <h3 class="fb-card-title">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9"
                      stroke-linecap="round" stroke-linejoin="round">
                      <rect x="3" y="4" width="18" height="7" rx="2"/>
                      <rect x="3" y="13" width="18" height="7" rx="2"/>
                      <path d="M7 7.5h.01M7 16.5h.01"/>
                    </svg>
                    {{lang.index_text9}}
                  </h3>
                </div>
                <el-table :data="productList" style="width: 100%" v-if="productList.length !== 0" v-loading="productListLoading">
                  <el-table-column prop="product_name" :label="lang.index_text10">
                    <template slot-scope="{row}">
                      <a :href="`/productdetail.htm?id=${row.id}`" class="fb-link" target="_blank">{{row.product_name}}</a>
                    </template>
                  </el-table-column>
                  <el-table-column prop="name" :label="lang.index_text12">
                    <template slot-scope="{row}">
                      <span>{{row.name}}</span>
                    </template>
                  </el-table-column>
                  <el-table-column prop="due_time" :label="lang.index_text13">
                    <template slot-scope="{row}">
                      <span :class="row.isOverdue ? 'fb-overdue' : ''">{{row.due_time | formateTime}}</span>
                    </template>
                  </el-table-column>
                  <el-table-column prop="client_notes" :label="lang.invoice_text139" show-overflow-tooltip>
                    <template slot-scope="{row}">
                      <span>{{row.client_notes || '--'}}</span>
                    </template>
                  </el-table-column>
                </el-table>
                <div v-if="productList.length === 0 && !productListLoading" class="fb-empty">
                  <svg viewBox="0 0 120 90" width="150" height="112" aria-hidden="true">
                    <ellipse cx="60" cy="78" rx="42" ry="7" fill="#eef3fb"/>
                    <rect x="26" y="26" width="68" height="44" rx="7" fill="#fff" stroke="#d6e2f5" stroke-width="2"/>
                    <path d="M26 40h68" stroke="#d6e2f5" stroke-width="2"/>
                    <circle cx="35" cy="33" r="2.4" fill="#cddcf2"/>
                    <circle cx="43" cy="33" r="2.4" fill="#cddcf2"/>
                    <circle cx="60" cy="56" r="9" fill="none" stroke="#1677FF" stroke-width="2.6" stroke-dasharray="4 4" stroke-linecap="round">
                      <animateTransform attributeName="transform" type="rotate" from="0 60 56" to="360 60 56" dur="7s" repeatCount="indefinite"/>
                    </circle>
                    <path d="M60 51v6l4 3" fill="none" stroke="#1677FF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                  <h4>{{lang.index_text14}}</h4>
                  <p>{{lang.index_text15}}</p>
                  <el-button @click="goGoodsList" type="primary">{{lang.index_text16}}</el-button>
                </div>
              </section>
            </div>

            <!-- ---------- 右栏 ---------- -->
            <div class="fb-home-side">
              <!-- 推介计划 -->
              <section class="fb-card fb-referral" v-if="showRight && isOpen" v-plugin="'IdcsmartRecommend'">
                <svg class="fb-ref-bg" viewBox="0 0 320 140" preserveAspectRatio="none" aria-hidden="true">
                  <defs>
                    <linearGradient id="fbRefGrad" x1="0" y1="0" x2="1" y2="1">
                      <stop offset="0%" stop-color="#1677FF"/>
                      <stop offset="100%" stop-color="#4f97ff"/>
                    </linearGradient>
                  </defs>
                  <rect width="320" height="140" fill="url(#fbRefGrad)"/>
                  <circle cx="268" cy="30" r="46" fill="#fff" fill-opacity=".08">
                    <animate attributeName="r" values="46;54;46" dur="6s" repeatCount="indefinite"/>
                  </circle>
                  <circle cx="286" cy="108" r="30" fill="#fff" fill-opacity=".1">
                    <animate attributeName="r" values="30;36;30" dur="8s" repeatCount="indefinite"/>
                  </circle>
                </svg>
                <div class="fb-ref-body">
                  <div class="fb-ref-row">
                    <span class="fb-ref-title">{{lang.referral_title1}}</span>
                    <span class="fb-ref-more" @click="toReferral">{{lang.referral_text14}}</span>
                  </div>
                  <p class="fb-ref-sub">{{lang.referral_title6}}</p>
                  <p class="fb-ref-line">{{lang.referral_text15}}</p>
                  <p class="fb-ref-line">{{lang.referral_text16}}</p>
                  <div class="fb-ref-url">
                    <span class="fb-ref-url-text" :title="promoterData.url">{{promoterData.url}}</span>
                    <span class="fb-ref-copy" @click="copyUrl(promoterData.url)">{{lang.referral_btn2}}</span>
                  </div>
                  <div class="fb-ref-stats">
                    <div class="fb-ref-stat">
                      <b>{{commonData.currency_prefix}}{{promoterData.withdrawable_amount}}</b>
                      <span>{{lang.referral_title2}}</span>
                    </div>
                    <div class="fb-ref-stat">
                      <b>{{commonData.currency_prefix}}{{promoterData.pending_amount}}</b>
                      <span>{{lang.referral_title4}}</span>
                    </div>
                  </div>
                </div>
              </section>

              <section class="fb-card fb-referral-closed" v-if="!showRight || !isOpen">
                <svg viewBox="0 0 120 90" width="128" height="96" aria-hidden="true">
                  <circle cx="60" cy="45" r="30" fill="#f2f7ff"/>
                  <circle cx="60" cy="45" r="30" fill="none" stroke="#d6e2f5" stroke-width="2" stroke-dasharray="5 6">
                    <animateTransform attributeName="transform" type="rotate" from="0 60 45" to="360 60 45" dur="20s" repeatCount="indefinite"/>
                  </circle>
                  <path d="M60 31v14l9 6" fill="none" stroke="#1677FF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                  <circle cx="60" cy="45" r="2.6" fill="#1677FF"/>
                </svg>
                <template v-if="showRight">
                  <h4>{{lang.index_text17}}</h4>
                  <p>{{lang.index_text18}}</p>
                  <button class="fb-btn-ghost" @click="openVisible = true">{{lang.index_text28}}</button>
                </template>
                <p v-else class="fb-ref-closed-text">{{lang.index_text21}}</p>
              </section>

              <!-- 最近工单 -->
              <section class="fb-card" v-if="ticketList.length !==0 " v-plugin="'IdcsmartTicket'">
                <div class="fb-card-hd">
                  <h3 class="fb-card-title">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9"
                      stroke-linecap="round" stroke-linejoin="round">
                      <path d="M20.5 12.6c0 3.9-3.8 7-8.5 7a10 10 0 0 1-2.6-.34L4.5 21l1.3-3.4A6.6 6.6 0 0 1 3.5 12.6c0-3.9 3.8-7 8.5-7s8.5 3.1 8.5 7z"/>
                    </svg>
                    {{lang.index_text22}}
                  </h3>
                  <span class="fb-card-more" @click="goWorkPage">···</span>
                </div>
                <div class="fb-list">
                  <div class="fb-ticket" v-for="item in ticketList" :key="item.id" @click="goTickDetail(item.id)">
                    <span class="fb-ticket-status" :style="{'background':`${item.color}`}">{{item.status}}</span>
                    <div class="fb-ticket-body">
                      <div class="fb-ticket-title">#{{item.ticket_num}} - {{item.title}}</div>
                      <div class="fb-ticket-type">{{item.name}}</div>
                    </div>
                  </div>
                </div>
              </section>

              <!-- 公告通知 -->
              <section class="fb-card" v-if="homeNewList.length !==0" v-plugin="'IdcsmartNews'">
                <div class="fb-card-hd">
                  <h3 class="fb-card-title">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9"
                      stroke-linecap="round" stroke-linejoin="round">
                      <path d="M4 9.5V7a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v10a2 2 0 0 0 2 2H6a2 2 0 0 1-2-2v-2.5"/>
                      <path d="M4 9.5h9.5a1.5 1.5 0 0 1 0 3H4z"/>
                    </svg>
                    {{lang.index_text23}}
                  </h3>
                  <span class="fb-card-more" @click="goNoticePage">···</span>
                </div>
                <div class="fb-list">
                  <div v-for="item in homeNewList" :key="item.id" class="fb-notice" @click="goNoticeDetail(item.id)">
                    <div class="fb-notice-main">
                      <span class="fb-notice-time">{{item.create_time | formareDay}}</span>
                      <span class="fb-notice-title">{{item.title}}</span>
                      <span class="fb-notice-type">{{item.type}}</span>
                    </div>
                    <svg class="fb-notice-arrow" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                      stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M9 6l6 6-6 6"/>
                    </svg>
                  </div>
                </div>
              </section>
            </div>
          </div>

          <!-- 确认开启弹窗 -->
          <el-dialog :title="lang.referral_title8" :visible.sync="openVisible" width="4.8rem" custom-class="open-dialog">
            <span>{{lang.referral_tips7}}</span>
            <span slot="footer" class="dialog-footer">
              <el-button class="btn-ok" type="primary" @click="openReferral">{{lang.referral_btn6}}</el-button>
              <el-button class="btn-no" @click="openVisible = false">{{lang.referral_btn7}}</el-button>
            </span>
          </el-dialog>
          <pay-dialog ref="payDialog" @payok="paySuccess"></pay-dialog>
          <credit-notice ref="creditNotice" @success="paySuccess"></credit-notice>
          <recharge-dialog ref="rechargeDialog" @success="rechargeSuccess"></recharge-dialog>
          <!-- 微信公众号 -->
          <div class="wx-code" v-if="hasWxPlugin && conectInfo.is_subscribe === 0">
            <el-popover width="200" trigger="hover" @show="getWxcode" placement="left">
              <div class="wx-box">
                <p class="tit">{{lang.wx_tip1}}</p>
                <div class="img" v-loading="codeLoading">
                  <img :src="wxQrcode" alt="" v-if="wxQrcode">
                </div>
              </div>
              <div class="wx-img" slot="reference"></div>
            </el-popover>
          </div>
        </el-main>
      </el-container>
    </el-container>
    <!-- 用户等级详情弹窗 -->
    <client-level-dialog ref="levelDialog"></client-level-dialog>
  </div>
  <!-- =======页面独有======= -->
  <script src="/{$template_catalog}/template/{$themes}/components/creditNotice/creditNotice.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/components/payDialog/payDialog.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/components/rechargeDialog/rechargeDialog.js"></script>
  <script src="/{$template_catalog_home}/template/{$themes_home}/api/finance.js"></script>
  <script src="/{$template_catalog_home}/template/{$themes_home}/api/home.js"></script>
  <script src="/{$template_catalog_home}/template/{$themes_home}/js/home.js"></script>
