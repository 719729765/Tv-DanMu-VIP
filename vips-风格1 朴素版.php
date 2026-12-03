
<?php
/**
 * VIP 会员页面
 * 工作日特价 / 周末原价 / 套餐独立倒计时 / B2 原生支付
 */

// 会员价格随星期变化，发送禁止缓存响应头，降低跨日显示旧价格的风险。
nocache_headers();

get_header();

/* =====================================================
 * 1. 时间与价格
 * ===================================================== */

$vip_now = current_datetime();
$vip_weekday = (int) $vip_now->format('N');
$vip_is_weekday = ($vip_weekday >= 1 && $vip_weekday <= 5);


/*
 * 工作日价格：
 * vip0 = 15
 * vip1 = 25
 * vip3 = 39.8
 *
 * 周末价格：
 * vip0 = 50
 * vip1 = 70
 * vip3 = 99
 */

$vip_packages = [
    'vip0' => [
        'name'         => '畅玩年卡',
        'icon'         => '🥉',
        'normal_price' => 50,
        'promo_price'  => 15,
        'duration'     => '365 天',
        'badge'        => '低价',
        'badge_class'  => 'low',
        'title_color'  => '#1e73be',
        'saving'       => '35',
        'benefits'     => [
            '📥 每天下载 10 次',
            '🎮 解锁海量精品游戏',
            '🌐 畅享多平台热门游戏',
            '→ 适合短期体验、日常下载',
        ],
    ],

    'vip1' => [
        'name'         => '永久畅玩卡',
        'icon'         => '💎',
        'normal_price' => 70,
        'promo_price'  => 25,
        'duration'     => '永久',
        'badge'        => '买断',
        'badge_class'  => 'buyout',
        'title_color'  => '#8224e3',
        'saving'       => '45',
        'benefits'     => [
            '📥 每天下载 30 次',
            '🎮 解锁海量精品游戏',
            '🌐 解锁多平台热门游戏',
            '💎 解锁独家汉化大作',
            '👑 永久畅享 LV2 会员权益',
            '→ 适合长期使用、高性价比之选',
        ],
    ],

    'vip3' => [
        'name'         => '至尊终身卡',
        'icon'         => '👑',
        'normal_price' => 99,
        'promo_price'  => 39.8,
        'duration'     => '永久',
        'badge'        => '最高权限',
        'badge_class'  => 'supreme',
        'title_color'  => '#dd9933',
        'saving'       => '59.2',
        'benefits'     => [
            '📥 每天下载不限次数',
            '👑 终身至尊会员身份',
            '🎮 解锁海量精品游戏',
            '🌐 解锁多平台 3A 经典热门',
            '💎 解锁更多独家汉化大作',
            '🌸 解锁欧美日系中文 Galgame',
            '→ 解锁至臻超玩 LV3 最高权限',
        ],
    ],
];

/*
 * 工作日倒计时：下一个周六 00:00:02
 * 周末倒计时：下一个周一 00:00:02
 */
if ($vip_is_weekday) {
    $vip_next_change = $vip_now->modify('next saturday')->setTime(0, 0, 2);
    $vip_countdown_label = '距离恢复原价';
    $vip_top_title = '🔥 工作日专属特价';
    $vip_top_desc = '工作日限时优惠，三个套餐均享专属价格';
} else {
    $vip_next_change = $vip_now->modify('next monday')->setTime(0, 0, 2);
    $vip_countdown_label = '距离特价恢复';
    $vip_top_title = '⏰ 周末价格已恢复';
    $vip_top_desc = '工作日专属优惠将在下周一重新开启';
}

$vip_countdown_timestamp = $vip_next_change->getTimestamp() * 1000;

/* 价格格式化 */
$vip_format_price = function ($price) {
    return rtrim(rtrim(number_format((float) $price, 2, '.', ''), '0'), '.');
};

/* =====================================================
 * 2. 购买记录
 * ===================================================== */

$danmu_data = [];

if (function_exists('B2Danmu_allinfo_data')) {
    $danmu_data = B2Danmu_allinfo_data([]);
}

if (!is_array($danmu_data)) {
    $danmu_data = [];
}

$allowed_tags = [
    'span' => [
        'class' => true,
        'style' => true,
    ],
    'strong' => [],
    'b' => [],
    'em' => [],
    'i' => [],
    'br' => [],
];

?>

<div id="vips" v-cloak>

    <div class="vip-top">
        <div class="content-area wrapper">
            <?php do_action('b2_vip_page_top'); ?>

            <div class="vip-user-status vip-current" v-if="data.user">
                <div class="vip-user-status-inner">
                    <div class="vip-user-avatar"><span>👤</span></div>
                    <div class="vip-user-info">
                        <span v-if="data.user=='guest'">
                            <?php echo __('您当前为游客，请登录以后操作','b2'); ?>
                        </span>
                        <span v-else-if="!data.user.vip.lv">
                            <?php echo __('您当前为普通用户，推荐加入订阅！','b2'); ?>
                        </span>
                        <div v-else>
                            <?php echo sprintf(__('您当前为%s用户，有效期至：%s','b2'),'<span v-html="data.user.vip.icon"></span>','<span v-text="data.user.time === \'long\' ? \'终身\' : data.user.time"></span>'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="content-area vip-page wrapper">
        <main id="main" class="site-main b2-radius" ref="vips">

    <!-- =================================================
         顶部活动提示
         不再放置倒计时，避免和套餐倒计时重复
    ================================================== -->

    <div class="vip-promo-panel <?php echo $vip_is_weekday ? 'is-weekday' : 'is-weekend'; ?>">

        <div class="vip-promo-title">
            <?php echo esc_html($vip_top_title); ?>
        </div>

        <div class="vip-promo-description">
            <?php echo esc_html($vip_top_desc); ?>
        </div>

    </div>

    <!-- =================================================
         三档会员套餐
    ================================================== -->

    <div class="vip-list">

        <?php foreach ($vip_packages as $vip_id => $package) : ?>

            <?php
            $vip_current_price = $vip_is_weekday
                ? $package['promo_price']
                : $package['normal_price'];
            ?>

            <div
                class="vip-list-in vip-card-<?php echo esc_attr($vip_id); ?>"
                data-current-price="<?php echo esc_attr($vip_format_price($vip_current_price)); ?>"
                data-promo-price="<?php echo esc_attr($vip_format_price($package['promo_price'])); ?>"
                data-normal-price="<?php echo esc_attr($vip_format_price($package['normal_price'])); ?>"
                data-saving="<?php echo esc_attr($package['saving']); ?>"
                data-package-name="<?php echo esc_attr($package['name']); ?>"
            >

                <!-- 右上角胶囊标签 -->
                <span class="vip-card-badge <?php echo esc_attr($package['badge_class']); ?>">
                    <?php echo esc_html($package['badge']); ?>
                </span>

                <!-- 套餐标题 -->
                <div class="vip-card-heading">

                    <div
                        class="vip-card-title"
                        style="color:<?php echo esc_attr($package['title_color']); ?>"
                    >
                        <span class="vip-card-icon">
                            <?php echo esc_html($package['icon']); ?>
                        </span>

                        <span>
                            <?php echo esc_html($package['name']); ?>
                        </span>
                    </div>

                    <div class="vip-card-duration">
                        <?php echo esc_html($package['duration']); ?>
                    </div>

                </div>

                <!-- 价格区域 -->
                <div class="vip-price-area">

                    <?php if ($vip_is_weekday) : ?>

                        <div class="vip-price-line">

                            <span class="vip-price-symbol">￥</span>

                            <span class="vip-price-current">
                                <?php echo esc_html($vip_format_price($package['promo_price'])); ?>
                            </span>

                            <span class="vip-price-divider">/</span>

                            <span class="vip-price-old">
                                ￥<?php echo esc_html($vip_format_price($package['normal_price'])); ?>
                            </span>

                        </div>

                        <div class="vip-saving">
                            🔥 立省 <?php echo esc_html($package['saving']); ?> 元
                        </div>

                    <?php else : ?>

                        <div class="vip-weekend-current-label" data-vip-current-label>当前周末价格</div>

                        <div class="vip-price-line vip-weekend-current-line">
                            <span class="vip-price-symbol">￥</span>
                            <span class="vip-price-current">
                                <?php echo esc_html($vip_format_price($package['normal_price'])); ?>
                            </span>
                            <span class="vip-price-divider vip-weekend-price-divider" style="display:none;">/</span>
                            <span class="vip-price-old vip-weekend-price-old" style="display:none;">
                                ￥<?php echo esc_html($vip_format_price($package['normal_price'])); ?>
                            </span>
                        </div>

                        <div class="vip-weekend-deal" data-vip-weekend-deal>
                            <div class="vip-weekend-deal-head">
                                <span class="vip-weekend-deal-label">✦ 周一至周五专属特价</span>
                                <span class="vip-weekend-deal-state" data-vip-deal-state>砍价即可解锁</span>
                            </div>
                            <div class="vip-weekend-deal-price-row">
                                <span class="vip-weekend-deal-currency">￥</span>
                                <strong class="vip-weekend-deal-price" data-vip-promo-display><?php echo esc_html($vip_format_price($package['promo_price'])); ?></strong>
                                <span class="vip-weekend-deal-suffix">工作日会员价</span>
                            </div>
                            <div class="vip-weekend-saving-note" data-vip-saving>
                                砍价后可省 ￥<?php echo esc_html($package['saving']); ?>
                            </div>
                        </div>

                        <div class="vip-weekend-hint">
                            现在开通需 ￥<?php echo esc_html($vip_format_price($package['normal_price'])); ?>，砍一刀即可解锁工作日特价。
                        </div>

                        <button
                            type="button"
                            class="vip-cut-button"
                            data-vip-cut
                        >
                            🔪 砍一刀，立省 ￥<?php echo esc_html($package['saving']); ?> · 解锁 ￥<?php echo esc_html($vip_format_price($package['promo_price'])); ?>
                        </button>

                    <?php endif; ?>

                </div>

                <!-- =================================================
                     每张卡片独立显示倒计时
                     三张卡共用同一个结束时间
                ================================================== -->

                <div class="vip-card-countdown <?php echo $vip_is_weekday ? 'countdown-weekday' : 'countdown-weekend'; ?>">

                    <div class="vip-countdown-heading">
                        <span class="vip-countdown-fire">
                            <?php echo $vip_is_weekday ? '🔥' : '⏰'; ?>
                        </span>

                        <span>
                            <?php echo esc_html($vip_countdown_label); ?>
                        </span>
                    </div>

                    <div
                        class="vip-countdown-time"
                        data-vip-countdown="<?php echo esc_attr($vip_id); ?>"
                    >
                        计算中...
                    </div>

                </div>

                <!-- 权益列表 -->
                <div class="vip-card-benefits">

                    <?php foreach ($package['benefits'] as $benefit) : ?>

                        <div class="vip-benefit-item">
                            <span class="vip-benefit-check">✓</span>
                            <span><?php echo esc_html($benefit); ?></span>
                        </div>

                    <?php endforeach; ?>

                </div>

                <!-- 购买按钮：保留 B2 原生 join() -->
                <div class="vip-card-action">

                    <button
                        type="button"
                        class="vip-buy-button <?php echo esc_attr($package['badge_class']); ?>"
                        @click="join('<?php echo esc_attr($vip_id); ?>','<?php echo esc_attr($package['name']); ?>',Number($event.currentTarget.closest('.vip-list-in').getAttribute('data-current-price')))"
                    >
                        立即开通
                        <span>→</span>
                    </button>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- =================================================
         会员说明
    ================================================== -->

    <div class="vip-notice">

        <div class="vip-notice-title">
            <span>📌</span> 会员开通说明
        </div>

        <div class="vip-notice-content">
            <p>1. 购买成功后，会员权益将按照对应套餐自动开通。</p>
            <p>2. 畅玩年卡有效期为 365 天，永久会员不设到期时间。</p>
            <p>3. 不同会员等级对应不同下载次数及资源访问权限。</p>
            <p>4. 工作日优惠价格周一至周五生效，周末恢复正常价格。</p>
            <p>5. 如付款成功但会员权益未到账，请保留订单记录并联系管理员。</p>
        </div>

    </div>

    <!-- =================================================
         常见问题
    ================================================== -->

    <div class="vip-faq">

        <div class="vip-section-title">
            <span>❓</span> 常见问题
        </div>

        <details class="vip-faq-item">
            <summary>购买会员后如何开通？</summary>
            <div class="vip-faq-answer">
                支付成功后系统会自动处理会员订单，正常情况下无需手动操作。
            </div>
        </details>

        <details class="vip-faq-item">
            <summary>年卡和永久会员有什么区别？</summary>
            <div class="vip-faq-answer">
                畅玩年卡有效期为 365 天；永久畅玩卡和至尊终身卡均为永久有效，
                但对应的下载次数及会员权限不同。
            </div>
        </details>

        <details class="vip-faq-item">
            <summary>工作日特价什么时候结束？</summary>
            <div class="vip-faq-answer">
                工作日特价在周一至周五生效，周六和周日恢复原价，
                下周一重新开启工作日优惠。
            </div>
        </details>

        <details class="vip-faq-item">
            <summary>购买后可以升级更高等级吗？</summary>
            <div class="vip-faq-answer">
                会员升级及补差价规则以网站实际会员订单和会员系统设置为准。
            </div>
        </details>

        <details class="vip-faq-item">
            <summary>付款成功但没有到账怎么办？</summary>
            <div class="vip-faq-answer">
                请保留支付订单记录，并联系网站管理员核实处理。
            </div>
        </details>

    </div>

    <!-- =================================================
         购买支持记录
    ================================================== -->

    <div class="vip-support-section">

        <div class="vip-section-title">
            <span>💗</span> 感谢支持本站的朋友
        </div>

        <div class="vip-support-list">

            <?php if (!empty($danmu_data)) : ?>

                <?php foreach ($danmu_data as $item) : ?>

                    <?php
                    $support_name = isset($item['user_id_name'])
                        ? $item['user_id_name']
                        : '热心用户';

                    $support_answer = isset($item['answer'])
                        ? $item['answer']
                        : '';
                    ?>

                    <div class="vip-support-item">

                        <div class="vip-support-name">
                            <?php echo esc_html($support_name); ?>
                        </div>

                        <div class="vip-support-message">
                            <?php
                            echo wp_kses(
                                $support_answer,
                                $allowed_tags
                            );
                            ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else : ?>

                <div class="vip-support-empty">
                    感谢每一位支持本站的朋友 ❤️
                </div>

            <?php endif; ?>

        </div>

    </div>

        </main>
    </div>
</div>

<!-- 周末砍价庆祝层：斩击解锁 + 金色能量环 + 专属特价券 -->
<div class="vip-fireworks-layer" id="vipFireworksLayer" aria-hidden="true"></div>
<div class="vip-celebration" id="vipCelebration" aria-hidden="true">
    <div class="vip-celebration-backdrop"></div>
    <div class="vip-celebration-glow"></div>
    <div class="vip-celebration-orbit vip-celebration-orbit-a"></div>
    <div class="vip-celebration-orbit vip-celebration-orbit-b"></div>
    <div class="vip-celebration-content">
        <button type="button" class="vip-celebration-close" id="vipCelebrationClose" aria-label="关闭砍价成功弹窗" title="关闭">
            <span aria-hidden="true">&times;</span>
        </button>
        <div class="vip-celebration-kicker">
            <span>WEEKEND SPECIAL</span>
            <b>PRICE UNLOCKED</b>
        </div>
        <div class="vip-celebration-girl-wrap">
            <span class="vip-celebration-spark vip-celebration-spark-a">✦</span>
            <span class="vip-celebration-spark vip-celebration-spark-b">✧</span>
            <img class="vip-celebration-girl" src="<?php echo esc_url( get_stylesheet_directory_uri() . '/img/vip-celebration-girl.webp' ); ?>" alt="" aria-hidden="true">
        </div>
        <div class="vip-celebration-jp" lang="ja">やったー！割引成功だよ！</div>
        <div class="vip-celebration-title">🎉 周末砍价成功！</div>
        <div class="vip-celebration-subtitle" id="vipCelebrationDesc">周末也能享受工作日超低价！</div>
        <div class="vip-celebration-ticket">
            <div class="vip-celebration-ticket-head">
                <span>VIP SPECIAL PRICE</span>
                <b>限时解锁</b>
            </div>
            <div class="vip-celebration-price-row">
                <span>本次专属解锁价</span>
                <strong id="vipCelebrationPrice"></strong>
            </div>
            <div class="vip-celebration-ticket-foot">
                <span>本次立省</span>
                <strong id="vipCelebrationSaving"></strong>
            </div>
        </div>
        <div class="vip-celebration-caption">优惠已应用到此套餐 · 现在开通即可享受</div>
    </div>
</div>

<style>

/* =====================================================
   页面基础
===================================================== */

#vips {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding-bottom: 35px;
    box-sizing: border-box;
}

#vips [v-cloak] {
    display: none !important;
}

/* =====================================================
   用户会员状态
===================================================== */

.vip-user-status {
    margin: 20px 0;
    padding: 20px;
    border-radius: 14px;
    background: linear-gradient(135deg, #f7f9ff, #edf3ff);
    border: 1px solid #e3eaff;
}

.vip-user-status-inner {
    display: flex;
    align-items: center;
    gap: 15px;
}

.vip-user-avatar {
    width: 55px;
    height: 55px;
    flex-shrink: 0;
    border-radius: 50%;
    overflow: hidden;
    color: #fff;
    background: linear-gradient(145deg, #4f8df5 0%, #3568d8 54%, #7049c8 100%);
    border: 1px solid rgba(49, 88, 177, .34);
    box-shadow: inset 0 1px 0 rgba(255,255,255,.32), 0 5px 14px rgba(58, 96, 190, .28);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
}

.vip-current {
    margin-top: 4px;
    color: #777;
    font-size: 13px;
    line-height: 1.6;
}

.vip-current strong {
    color: #d88724;
}

.vip-user-name {
    font-size: 17px;
    font-weight: 700;
    color: #333;
    margin-bottom: 5px;
}

.vip-user-level,
.vip-user-expire {
    color: #777;
    font-size: 13px;
    margin-top: 4px;
}

/* =====================================================
   页面介绍
===================================================== */

.vip-page-intro {
    text-align: center;
    padding: 25px 10px 20px;
}

.vip-intro-icon {
    font-size: 38px;
    margin-bottom: 8px;
}

.vip-page-intro h2 {
    font-size: 25px;
    font-weight: 800;
    color: #333;
    margin: 5px 0 12px;
}

.vip-page-intro p {
    color: #888;
    font-size: 14px;
    margin: 0;
}

/* =====================================================
   顶部活动提示
===================================================== */

.vip-promo-panel {
    margin: 15px 0 25px;
    padding: 17px 20px;
    border-radius: 14px;
    text-align: center;
}

.vip-promo-panel.is-weekday {
    position: relative;
    overflow: hidden;
    background:
        radial-gradient(circle at 12% 0%, rgba(255, 218, 137, .27), transparent 38%),
        radial-gradient(circle at 92% 100%, rgba(255, 128, 72, .24), transparent 42%),
        linear-gradient(120deg, #87351f 0%, #b94d24 48%, #963b22 100%);
    border: 1px solid #cf7444;
    box-shadow: 0 8px 24px rgba(145, 57, 28, .22), inset 0 1px 0 rgba(255, 255, 255, .18);
}

.vip-promo-panel.is-weekday::before {
    content: "";
    position: absolute;
    top: 0;
    left: 8%;
    right: 8%;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255, 245, 220, .78), transparent);
}

.vip-promo-panel.is-weekend {
    position: relative;
    overflow: hidden;
    background:
        radial-gradient(circle at 12% 0%, rgba(126, 160, 255, .30), transparent 38%),
        radial-gradient(circle at 92% 100%, rgba(174, 118, 255, .24), transparent 42%),
        linear-gradient(120deg, #263b78 0%, #3e438d 48%, #514080 100%);
    border: 1px solid #5969ad;
    box-shadow: 0 8px 24px rgba(43, 53, 112, .20), inset 0 1px 0 rgba(255, 255, 255, .16);
}

.vip-promo-panel.is-weekend::before {
    content: "";
    position: absolute;
    top: 0;
    left: 8%;
    right: 8%;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .72), transparent);
}

.vip-promo-title {
    font-size: 19px;
    font-weight: 800;
    color: #e66b20;
    margin-bottom: 5px;
}

.is-weekday .vip-promo-title,
.is-weekend .vip-promo-title {
    color: #fff;
    text-shadow: 0 2px 10px rgba(38, 20, 12, .30);
}

.vip-promo-description {
    color: #8a6a55;
    font-size: 13px;
}

.is-weekday .vip-promo-description {
    color: #ffeadb;
    text-shadow: 0 1px 5px rgba(53, 24, 12, .24);
}

.is-weekend .vip-promo-description {
    color: #e1e7ff;
    text-shadow: 0 1px 5px rgba(8, 16, 52, .20);
}

/* =====================================================
   会员卡片布局
===================================================== */

.vip-list {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
    align-items: stretch;
}

.vip-list-in {
    position: relative;
    min-width: 0;
    padding: 25px 20px 22px;
    border-radius: 16px;
    background: #fff;
    border: 1px solid #eee;
    box-shadow: 0 5px 22px rgba(0, 0, 0, .045);
    box-sizing: border-box;
    overflow: visible;
    transition: transform .25s ease, box-shadow .25s ease;
}

.vip-list-in:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, .09);
}

.vip-card-vip0 {
    border-top: 3px solid #409eff;
}

.vip-card-vip1 {
    border-top: 3px solid #a66be8;
}

.vip-card-vip3 {
    border-top: 3px solid #e6ad45;
}

/* =====================================================
   右上角胶囊标签
===================================================== */

.vip-card-badge {
    position: absolute;
    top: 14px;
    right: 14px;
    z-index: 5;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 25px;
    padding: 5px 13px;
    border-radius: 999px;
    color: #fff !important;
    font-size: 12px;
    font-weight: 800;
    line-height: 1;
    white-space: nowrap;
    letter-spacing: .5px;
    box-shadow: 0 3px 9px rgba(0, 0, 0, .13);
}

.vip-card-badge.low {
    background: linear-gradient(135deg, #55b4ff, #1672d4);
}

.vip-card-badge.buyout {
    background: linear-gradient(135deg, #bd83ff, #7928ca);
}

.vip-card-badge.supreme {
    background: linear-gradient(135deg, #ffd66b, #d98b16);
}

/* =====================================================
   卡片标题
===================================================== */

.vip-card-heading {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    padding-right: 90px;
    min-height: 55px;
}

.vip-card-title {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 19px;
    font-weight: 800;
    line-height: 1.4;
}

.vip-card-icon {
    font-size: 22px;
}

.vip-card-duration {
    margin-top: 6px;
    font-size: 12px;
    color: #999;
}

/* =====================================================
   价格区域
===================================================== */

.vip-price-area {
    margin: 22px 0 12px;
    min-height: 65px;
}

.vip-price-line {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 3px;
}

.vip-price-symbol {
    color: #e85b36;
    font-size: 20px;
    font-weight: 700;
}

.vip-price-current {
    color: #e85b36;
    font-size: 37px;
    font-weight: 900;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
}

.vip-price-divider {
    color: #bbb;
    font-size: 17px;
    margin: 0 5px;
}

.vip-price-old {
    color: #aaa;
    font-size: 15px;
    text-decoration: line-through;
    text-decoration-color: #e47c6b;
    text-decoration-thickness: 2px;
}

.vip-saving {
    display: inline-flex;
    align-items: center;
    margin-top: 9px;
    padding: 5px 11px;
    border-radius: 20px;
    color: #fff;
    font-size: 12px;
    font-weight: 800;
    background: linear-gradient(100deg, #ff884c, #f04d42, #ff884c);
    background-size: 200% 100%;
    box-shadow: 0 3px 10px rgba(240, 77, 66, .22);
    animation: vipSavingShine 2.5s ease-in-out infinite,
               vipSavingPulse 2s ease-in-out infinite;
}

.vip-weekend-hint {
    margin-top: 8px;
    font-size: 12px;
    color: #8793b5;
}

/* =====================================================
   套餐专属倒计时
===================================================== */

.vip-card-countdown {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin: 12px 0 17px;
    padding: 10px 11px;
    border-radius: 10px;
    box-sizing: border-box;
}

.countdown-weekday {
    background: linear-gradient(110deg, #fff0e9, #fff6ed);
    border: 1px solid #ffe0d2;
}

.countdown-weekend {
    background: linear-gradient(110deg, #eef3ff, #f5f1ff);
    border: 1px solid #e2e7ff;
}

.vip-countdown-heading {
    display: flex;
    align-items: center;
    gap: 5px;
    color: #d85c36;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.countdown-weekend .vip-countdown-heading {
    color: #6e7fbd;
}

.vip-countdown-fire {
    font-size: 14px;
}

.vip-countdown-time {
    color: #e34f37;
    font-size: 15px;
    font-weight: 900;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    letter-spacing: .3px;
}

.countdown-weekend .vip-countdown-time {
    color: #6978b5;
}

/* =====================================================
   权益列表
===================================================== */

.vip-card-benefits {
    min-height: 175px;
    padding-top: 8px;
    border-top: 1px dashed #eee;
}

.vip-benefit-item {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin: 12px 0;
    color: #666;
    font-size: 13px;
    line-height: 1.6;
}

.vip-benefit-check {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 17px;
    height: 17px;
    margin-top: 1px;
    border-radius: 50%;
    background: #e9f8ef;
    color: #36ad69;
    font-size: 11px;
    font-weight: 900;
}

/* =====================================================
   购买按钮
===================================================== */

.vip-card-action {
    margin-top: 20px;
}

.vip-buy-button {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    min-height: 43px;
    padding: 10px 15px;
    border: 0;
    border-radius: 25px;
    color: #fff !important;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    transition: opacity .2s ease, transform .2s ease;
}

.vip-buy-button:hover {
    opacity: .9;
    transform: translateY(-2px);
}

.vip-buy-button.low {
    background: linear-gradient(135deg, #55b4ff, #1672d4);
}

.vip-buy-button.buyout {
    background: linear-gradient(135deg, #bd83ff, #7928ca);
}

.vip-buy-button.supreme {
    background: linear-gradient(135deg, #ffd66b, #d98b16);
}

/* =====================================================
   会员说明
===================================================== */

.vip-notice {
    margin-top: 28px;
    padding: 20px;
    border-radius: 13px;
    background: #fafafa;
    border: 1px solid #eee;
}

.vip-notice-title {
    font-size: 16px;
    font-weight: 800;
    color: #444;
    margin-bottom: 12px;
}

.vip-notice-content p {
    margin: 8px 0;
    color: #888;
    font-size: 13px;
    line-height: 1.7;
}

/* =====================================================
   FAQ
===================================================== */

.vip-faq {
    margin-top: 30px;
}

.vip-section-title {
    margin-bottom: 15px;
    font-size: 19px;
    font-weight: 800;
    color: #333;
}

.vip-faq-item {
    margin-bottom: 10px;
    padding: 14px 17px;
    border: 1px solid #eee;
    border-radius: 10px;
    background: #fff;
}

.vip-faq-item summary {
    position: relative;
    color: #444;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    list-style: none;
}

.vip-faq-item summary::-webkit-details-marker {
    display: none;
}

.vip-faq-item summary::after {
    content: '+';
    position: absolute;
    right: 0;
    top: -2px;
    color: #999;
    font-size: 20px;
}

.vip-faq-item[open] summary::after {
    content: '−';
}

.vip-faq-answer {
    padding-top: 12px;
    color: #888;
    font-size: 13px;
    line-height: 1.8;
}

/* =====================================================
   购买支持记录
===================================================== */

.vip-support-section {
    margin-top: 30px;
}

.vip-support-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.vip-support-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 15px;
    border: 1px solid #f0f0f0;
    border-radius: 10px;
    background: #fff;
    min-width: 0;
}

.vip-support-name {
    flex-shrink: 0;
    color: #777;
    font-size: 13px;
    font-weight: 700;
}

.vip-support-message {
    min-width: 0;
    color: #aaa;
    font-size: 12px;
    overflow-wrap: anywhere;
}

.vip-support-empty {
    padding: 20px;
    text-align: center;
    color: #aaa;
    font-size: 13px;
    background: #fafafa;
    border-radius: 10px;
}

/* =====================================================
   动画
===================================================== */

@keyframes vipSavingShine {
    0% {
        background-position: 100% 0;
    }
    100% {
        background-position: -100% 0;
    }
}

@keyframes vipSavingPulse {
    0%, 100% {
        box-shadow: 0 3px 10px rgba(240, 77, 66, .18);
    }
    50% {
        box-shadow: 0 4px 16px rgba(240, 77, 66, .38);
    }
}

/* =====================================================
   手机端适配
===================================================== */

@media screen and (max-width: 768px) {

    .vip-list {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .vip-list-in {
        padding: 22px 18px;
    }

    .vip-card-benefits {
        min-height: auto;
    }

    .vip-price-current {
        font-size: 34px;
    }

    .vip-page-intro h2 {
        font-size: 21px;
    }

    .vip-support-list {
        grid-template-columns: 1fr;
    }

    .vip-card-badge {
        top: 12px;
        right: 12px;
        padding: 5px 11px;
        font-size: 11px;
    }

    .vip-card-heading {
        padding-right: 85px;
    }

    .vip-card-countdown {
        padding: 10px;
    }

    .vip-countdown-heading {
        font-size: 12px;
    }

    .vip-countdown-time {
        font-size: 14px;
    }
}

@media screen and (max-width: 360px) {

    .vip-card-countdown {
        align-items: flex-start;
        flex-direction: column;
        gap: 5px;
    }

    .vip-countdown-time {
        font-size: 16px;
    }

}

/* 减少动态效果 */
@media (prefers-reduced-motion: reduce) {
    .vip-saving,
    .vip-list-in {
        animation: none !important;
        transition: none !important;
    }
}


/* =====================================================
   周末砍价按钮、解锁斩击、庆祝特效
===================================================== */

.vip-saving-muted {
    color: #929292 !important;
    background: #eeeeee !important;
    box-shadow: none !important;
    animation: none !important;
}

.vip-cut-button {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    width: 100%;
    min-height: 42px;
    margin-top: 10px;
    padding: 10px 14px;
    border: 1px solid #ffc49f;
    border-radius: 22px;
    color: #c94b2c;
    background: linear-gradient(115deg, #fff8ed 0%, #ffe5d4 48%, #fff2df 100%);
    box-shadow: 0 4px 13px rgba(224, 104, 57, .10), inset 0 1px 0 rgba(255,255,255,.9);
    font-size: 13px;
    font-weight: 850;
    cursor: pointer;
    transition: transform .22s ease, box-shadow .22s ease, opacity .35s ease;
}

.vip-cut-button::after {
    content: "";
    position: absolute;
    z-index: -1;
    top: -60%;
    left: -75%;
    width: 48%;
    height: 220%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.88), transparent);
    transform: rotate(22deg);
}

.vip-cut-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 18px rgba(235, 103, 62, .20), inset 0 1px 0 rgba(255,255,255,.95);
}

.vip-cut-button:hover::after {
    animation: vipCutButtonShine .75s ease-out;
}

.vip-cut-button.is-cutting {
    animation: vipCutButtonPress .38s ease both;
}

.vip-cut-button.is-success {
    color: #777;
    background: linear-gradient(135deg, #f2f2f2, #e7e7e7);
    border-color: #e3e3e3;
    box-shadow: none;
    cursor: default;
    pointer-events: none;
}

.vip-cut-button.is-success::after {
    display: none;
}

.vip-cut-button.is-leaving {
    opacity: 0;
    transform: translateY(8px) scale(.96);
}

.vip-list-in.vip-cut-unlocked {
    border-color: #ffc18f;
    box-shadow: 0 10px 32px rgba(240, 133, 63, .18), 0 0 0 1px rgba(255, 213, 154, .45);
}

.vip-list-in.vip-cut-unlocked::after {
    content: "";
    position: absolute;
    inset: -2px;
    border: 1px solid rgba(255, 177, 93, .85);
    border-radius: inherit;
    pointer-events: none;
    animation: vipCardRim 1s ease-out both;
}

.vip-list-in.vip-cut-unlocked .vip-price-current {
    color: #e64f35;
    animation: vipPricePop .72s cubic-bezier(.16, 1.25, .3, 1) both;
}

.vip-cut-slash {
    position: absolute;
    z-index: 8;
    inset: 0;
    overflow: hidden;
    border-radius: inherit;
    pointer-events: none;
}

.vip-cut-slash::before {
    content: "";
    position: absolute;
    top: 22%;
    left: -90%;
    width: 190%;
    height: 42%;
    opacity: 0;
    background: linear-gradient(180deg, transparent 0%, rgba(255,255,255,.96) 34%, rgba(255,216,132,.92) 52%, rgba(255,255,255,.2) 72%, transparent 100%);
    filter: blur(1px);
    transform: rotate(-17deg) scaleX(.2);
    animation: vipSlashSweep .72s cubic-bezier(.18,.72,.22,1) both;
}

.vip-cut-slash::after {
    content: "✦";
    position: absolute;
    top: 24%;
    right: 16%;
    color: #ffc45d;
    font-size: 32px;
    text-shadow: 0 0 12px rgba(255,177,69,.8);
    animation: vipSlashSpark .72s ease-out both;
}

@keyframes vipCutButtonShine {
    from { left: -75%; }
    to { left: 135%; }
}

@keyframes vipCutButtonPress {
    0% { transform: scale(1); }
    35% { transform: scale(.96); filter: brightness(1.08); }
    100% { transform: scale(1); }
}

@keyframes vipCardRim {
    0% { opacity: 1; transform: scale(.985); }
    100% { opacity: 0; transform: scale(1.025); }
}

@keyframes vipSlashSweep {
    0% { opacity: 0; left: -100%; transform: rotate(-17deg) scaleX(.15); }
    22% { opacity: 1; }
    100% { opacity: 0; left: 20%; transform: rotate(-17deg) scaleX(1); }
}

@keyframes vipSlashSpark {
    0% { opacity: 0; transform: scale(.2) rotate(-30deg); }
    35% { opacity: 1; transform: scale(1.35) rotate(15deg); }
    100% { opacity: 0; transform: scale(.6) rotate(70deg) translateY(-25px); }
}

@keyframes vipPricePop {
    0% { transform: scale(.72); }
    62% { transform: scale(1.16); }
    100% { transform: scale(1); }
}

/* 全屏粒子层：只负责装饰，不拦截页面点击 */
.vip-fireworks-layer {
    position: fixed;
    inset: 0;
    z-index: 999990;
    overflow: hidden;
    pointer-events: none;
    contain: strict;
}

.vip-screen-flash {
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse at 50% 42%, rgba(255,255,255,.78) 0%, rgba(255,233,185,.26) 28%, transparent 68%);
    animation: vipScreenFlash .72s ease-out forwards;
}

.vip-firework-particle {
    position: absolute;
    left: var(--x);
    top: var(--y);
    width: var(--size, 5px);
    height: var(--size, 5px);
    border-radius: 50%;
    background: hsl(var(--hue), 100%, 72%);
    box-shadow: 0 0 7px 1px hsla(var(--hue), 100%, 72%, .75), 0 0 17px hsla(var(--hue), 100%, 65%, .48);
    animation: vipFireworkBurst 1.55s cubic-bezier(.12,.7,.25,1) forwards;
}

.vip-firework-particle.is-star {
    width: 7px;
    height: 7px;
    border-radius: 1px;
    clip-path: polygon(50% 0%, 63% 36%, 100% 50%, 63% 64%, 50% 100%, 37% 64%, 0% 50%, 37% 36%);
    background: #fff9dc;
    box-shadow: 0 0 11px 3px rgba(255, 224, 139, .82);
}

.vip-firework-particle.is-glitter {
    width: 3px;
    height: 12px;
    border-radius: 3px;
}

.vip-confetti {
    position: absolute;
    top: -28px;
    left: var(--x);
    width: var(--w);
    height: var(--h);
    border-radius: 2px;
    background: linear-gradient(135deg, hsl(var(--hue), 96%, 72%), hsl(calc(var(--hue) + 24), 95%, 56%));
    box-shadow: 0 0 7px rgba(255,255,255,.35);
    animation: vipConfettiFall var(--duration) cubic-bezier(.2,.65,.35,1) forwards;
    animation-delay: var(--delay);
}

.vip-confetti.is-ribbon {
    width: 5px;
    border-radius: 999px;
}

.vip-twinkle {
    position: absolute;
    left: var(--x);
    top: var(--y);
    color: #fff8d8;
    font-size: var(--size);
    line-height: 1;
    text-shadow: 0 0 9px rgba(255, 216, 127, .95);
    animation: vipTwinkle 1.25s ease-in-out var(--delay) both;
}

@keyframes vipScreenFlash {
    0% { opacity: 0; }
    20% { opacity: 1; }
    100% { opacity: 0; }
}

@keyframes vipFireworkBurst {
    0% { opacity: 1; transform: translate(0,0) rotate(0) scale(.25); }
    70% { opacity: 1; }
    100% { opacity: 0; transform: translate(var(--dx),var(--dy)) rotate(260deg) scale(.05); }
}

@keyframes vipConfettiFall {
    0% { opacity: 0; transform: translate3d(0,-5vh,0) rotate(0) scale(.7); }
    12% { opacity: 1; }
    100% { opacity: 0; transform: translate3d(var(--drift),110vh,0) rotate(var(--spin)) scale(1); }
}

@keyframes vipTwinkle {
    0% { opacity: 0; transform: scale(.2) rotate(-35deg); }
    35% { opacity: 1; transform: scale(1.25) rotate(15deg); }
    100% { opacity: 0; transform: scale(.45) rotate(55deg) translateY(-16px); }
}

/* 庆祝主视觉：轻微压暗背景，让中间的角色与特价券成为焦点 */
.vip-celebration {
    position: fixed;
    inset: 0;
    z-index: 999995;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 18px;
    box-sizing: border-box;
    pointer-events: none;
    opacity: 0;
    visibility: hidden;
    text-align: center;
}

.vip-celebration.is-active {
    visibility: visible;
    animation: vipCelebrationIn .3s ease-out forwards, vipCelebrationOut .55s ease-in 4.65s forwards;
}

.vip-celebration-backdrop {
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse at center, rgba(255,247,237,.20) 0%, rgba(37,20,48,.30) 100%);
    -webkit-backdrop-filter: blur(2px);
    backdrop-filter: blur(2px);
}

.vip-celebration-glow {
    position: absolute;
    width: min(92vw, 760px);
    aspect-ratio: 1;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255,226,159,.72) 0%, rgba(255,210,231,.38) 34%, rgba(255,241,215,.10) 58%, transparent 72%);
    filter: blur(12px);
    transform: scale(.6);
    opacity: 0;
}

.vip-celebration.is-active .vip-celebration-glow {
    animation: vipGlowPulse 2.5s ease-in-out .15s infinite alternate;
}

.vip-celebration-orbit {
    position: absolute;
    width: min(88vw, 710px);
    aspect-ratio: 1;
    border: 1px solid rgba(255, 225, 161, .5);
    border-radius: 50%;
    opacity: 0;
    pointer-events: none;
}

.vip-celebration-orbit-a {
    border-style: dashed;
    border-width: 1px;
}

.vip-celebration-orbit-b {
    width: min(72vw, 590px);
    border-color: rgba(255,255,255,.62);
    border-style: dotted;
}

.vip-celebration.is-active .vip-celebration-orbit-a {
    animation: vipOrbitIn .9s ease-out .08s forwards, vipOrbitSpin 24s linear .98s infinite;
}

.vip-celebration.is-active .vip-celebration-orbit-b {
    animation: vipOrbitIn .9s ease-out .18s forwards, vipOrbitSpinReverse 30s linear 1.08s infinite;
}

.vip-celebration-content {
    position: relative;
    z-index: 2;
    width: min(94vw, 540px);
    max-height: 92vh;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 22px 28px 20px;
    box-sizing: border-box;
    border: 1px solid rgba(255,255,255,.92);
    border-radius: 28px;
    background: linear-gradient(155deg, rgba(255,255,255,.98) 0%, rgba(255,249,242,.98) 48%, rgba(255,241,248,.98) 100%);
    box-shadow: 0 24px 80px rgba(28, 14, 36, .28), 0 0 0 7px rgba(255,255,255,.12), inset 0 1px 0 #fff;
    text-shadow: 0 1px 3px rgba(119, 69, 91, .08);
    opacity: 0;
    transform: translateY(35px) scale(.78) rotateX(9deg);
}

/* 右上角关闭按钮：可手动关闭，不影响自动消失 */
.vip-celebration-close {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    padding: 0;
    border: 1px solid rgba(180, 126, 150, .22);
    border-radius: 50%;
    color: #936d82;
    background: rgba(255, 255, 255, .88);
    box-shadow: 0 3px 10px rgba(119, 69, 91, .10);
    font-family: Arial, sans-serif;
    font-size: 23px;
    font-weight: 400;
    line-height: 1;
    cursor: pointer;
    pointer-events: auto;
    -webkit-tap-highlight-color: transparent;
    transition: color .18s ease, background .18s ease, transform .18s ease, box-shadow .18s ease;
}

.vip-celebration-close:hover {
    color: #fff;
    background: linear-gradient(135deg, #e879a0, #be6eaa);
    box-shadow: 0 5px 13px rgba(190, 110, 170, .24);
    transform: rotate(90deg) scale(1.05);
}

.vip-celebration-close:focus-visible {
    outline: 3px solid rgba(190, 110, 170, .35);
    outline-offset: 3px;
}

.vip-celebration-content::before {
    content: "";
    position: absolute;
    top: 0;
    left: 8%;
    width: 84%;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.98), transparent);
}

.vip-celebration.is-active .vip-celebration-content {
    animation: vipStageEnter .72s cubic-bezier(.16,1.18,.3,1) .05s forwards;
}

.vip-celebration-kicker {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 2px;
    padding: 6px 12px;
    border: 1px solid #f4dfb4;
    border-radius: 999px;
    color: #9a7138;
    background: linear-gradient(90deg, #fff8e7, #fffdf5);
    font-size: 10px;
    font-weight: 950;
    letter-spacing: .16em;
}

.vip-celebration-kicker b {
    color: #c78a31;
    font-weight: 950;
}

.vip-celebration-girl-wrap {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 0;
    margin-top: 1px;
}

.vip-celebration-girl {
    position: relative;
    z-index: 1;
    display: block;
    width: clamp(155px, 26vw, 245px);
    max-height: 27vh;
    object-fit: contain;
    filter: drop-shadow(0 10px 22px rgba(197,93,160,.22));
    transform-origin: 50% 80%;
}

.vip-celebration.is-active .vip-celebration-girl {
    animation: vipGirlEntrance .72s cubic-bezier(.16,1.3,.35,1) .22s both, vipGirlFloat 2.7s ease-in-out 1s infinite;
}

.vip-celebration-spark {
    position: absolute;
    z-index: 2;
    color: #e8b94f;
    text-shadow: 0 0 13px rgba(255,202,94,.65);
    opacity: 0;
}

.vip-celebration-spark-a {
    top: 22%;
    left: 17%;
    font-size: 27px;
}

.vip-celebration-spark-b {
    top: 13%;
    right: 17%;
    color: #d88eb1;
    font-size: 34px;
}

.vip-celebration.is-active .vip-celebration-spark-a {
    animation: vipSparkFloat 1.8s ease-in-out .62s infinite;
}

.vip-celebration.is-active .vip-celebration-spark-b {
    animation: vipSparkFloat 2.1s ease-in-out .84s infinite reverse;
}

.vip-celebration-jp {
    margin-top: -3px;
    color: #c37ba0;
    font-size: clamp(14px, 2.7vw, 19px);
    font-weight: 950;
    letter-spacing: .08em;
}

.vip-celebration-title {
    margin-top: 3px;
    color: #df527f;
    font-size: clamp(25px, 4.8vw, 38px);
    font-weight: 1000;
    line-height: 1.25;
    letter-spacing: .02em;
    text-shadow: 0 2px 0 #fff, 0 5px 18px rgba(224,73,139,.19);
}

.vip-celebration.is-active .vip-celebration-title {
    animation: vipTitlePop .62s cubic-bezier(.16,1.25,.3,1) .38s both;
}

.vip-celebration-subtitle {
    margin-top: 5px;
    color: #755668;
    font-size: clamp(12px, 2.2vw, 15px);
    font-weight: 750;
    line-height: 1.5;
}

.vip-celebration-ticket {
    width: min(100%, 390px);
    margin-top: 13px;
    padding: 11px 16px 10px;
    border: 1px solid #f0d49d;
    border-radius: 15px;
    background: linear-gradient(115deg, #fff9e9 0%, #fff0d1 48%, #fff8e9 100%);
    box-shadow: 0 7px 18px rgba(191, 139, 53, .12), inset 0 1px 0 rgba(255,255,255,.95);
    box-sizing: border-box;
    opacity: 0;
    transform: translateY(14px) scale(.96);
}

.vip-celebration.is-active .vip-celebration-ticket {
    animation: vipTicketEnter .58s cubic-bezier(.16,1.15,.3,1) .55s forwards;
}

.vip-celebration-ticket-head,
.vip-celebration-ticket-foot,
.vip-celebration-price-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.vip-celebration-ticket-head {
    padding-bottom: 6px;
    border-bottom: 1px dashed rgba(191, 145, 71, .34);
    color: #9d7a45;
    font-size: 9px;
    font-weight: 950;
    letter-spacing: .16em;
}

.vip-celebration-ticket-head b {
    padding: 3px 7px;
    border-radius: 999px;
    color: #fff;
    background: linear-gradient(90deg, #e8a84a, #d88942);
    font-size: 9px;
    letter-spacing: .04em;
}

.vip-celebration-price-row {
    padding: 7px 0 5px;
    color: #8a704d;
    font-size: 12px;
    font-weight: 750;
}

.vip-celebration-price {
    color: #d94a45;
    font-size: clamp(27px, 5vw, 36px);
    font-weight: 1000;
    line-height: 1.1;
    letter-spacing: -.03em;
    text-shadow: 0 2px 0 rgba(255,255,255,.8);
}

.vip-celebration-ticket-foot {
    padding-top: 6px;
    border-top: 1px dashed rgba(191, 145, 71, .28);
    color: #987c56;
    font-size: 11px;
    font-weight: 750;
}

.vip-celebration-ticket-foot strong {
    color: #df6847;
    font-size: 14px;
    font-weight: 950;
}

.vip-celebration-caption {
    margin-top: 10px;
    color: #a17d93;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: .04em;
}

@keyframes vipCelebrationIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes vipCelebrationOut { to { opacity: 0; visibility: hidden; } }
@keyframes vipGlowPulse { from { transform: scale(.78); opacity: .52; } to { transform: scale(1.08); opacity: 1; } }
@keyframes vipOrbitIn { from { opacity: 0; transform: scale(.68) rotate(-24deg); } to { opacity: .8; transform: scale(1) rotate(0); } }
@keyframes vipOrbitSpin { from { transform: rotate(0); } to { transform: rotate(360deg); } }
@keyframes vipOrbitSpinReverse { from { transform: rotate(360deg); } to { transform: rotate(0); } }
@keyframes vipStageEnter { 0% { opacity: 0; transform: translateY(35px) scale(.78) rotateX(9deg); } 72% { opacity: 1; transform: translateY(-5px) scale(1.025) rotateX(0); } 100% { opacity: 1; transform: translateY(0) scale(1) rotateX(0); } }
@keyframes vipGirlEntrance { 0% { opacity: 0; transform: translateY(30px) scale(.72) rotate(-5deg); } 75% { opacity: 1; transform: translateY(-4px) scale(1.035) rotate(2deg); } 100% { opacity: 1; transform: translateY(0) scale(1) rotate(0); } }
@keyframes vipGirlFloat { 0%,100% { transform: translateY(0) rotate(0); } 50% { transform: translateY(-6px) rotate(1deg); } }
@keyframes vipTitlePop { from { opacity: 0; transform: translateY(12px) scale(.82); } to { opacity: 1; transform: translateY(0) scale(1); } }
@keyframes vipTicketEnter { from { opacity: 0; transform: translateY(14px) scale(.96); } to { opacity: 1; transform: translateY(0) scale(1); } }
@keyframes vipSparkFloat { 0%,100% { opacity: .45; transform: translateY(0) scale(.85) rotate(-8deg); } 50% { opacity: 1; transform: translateY(-11px) scale(1.15) rotate(12deg); } }

@media (max-width: 480px) {
    .vip-celebration { padding: 12px; }
    .vip-celebration-close { top: 9px; right: 9px; width: 30px; height: 30px; font-size: 21px; }
    .vip-celebration-content { width: min(94vw, 430px); padding: 16px 16px 15px; border-radius: 23px; }
    .vip-celebration-girl { width: clamp(130px, 36vw, 190px); max-height: 23vh; }
    .vip-celebration-ticket { margin-top: 9px; padding: 9px 12px; }
    .vip-celebration-caption { margin-top: 7px; font-size: 9px; }
    .vip-celebration-orbit { width: 96vw; }
}

@media (max-height: 650px) {
    .vip-celebration-content { padding-top: 12px; padding-bottom: 12px; }
    .vip-celebration-girl { max-height: 19vh; width: clamp(115px, 22vw, 180px); }
    .vip-celebration-ticket { margin-top: 7px; }
    .vip-celebration-jp { font-size: 13px; }
    .vip-celebration-caption { margin-top: 5px; }
}

@media (prefers-reduced-motion: reduce) {
    .vip-firework-particle,
    .vip-confetti,
    .vip-twinkle,
    .vip-celebration-orbit,
    .vip-celebration-glow,
    .vip-celebration-girl,
    .vip-celebration-title,
    .vip-celebration-ticket,
    .vip-celebration-spark,
    .vip-celebration-content,
    .vip-celebration.is-active,
    .vip-cut-button.is-cutting,
    .vip-list-in.vip-cut-unlocked .vip-price-current,
    .vip-cut-slash::before,
    .vip-cut-slash::after {
        animation: none !important;
    }
    .vip-celebration.is-active { opacity: 1; visibility: visible; }
    .vip-celebration-content,
    .vip-celebration-ticket { opacity: 1; transform: none; }
    .vip-celebration-spark { opacity: .8; }
}


/* =====================================================
   VIP 页面布局优化：会员状态、套餐卡片、内容模块与响应式
   仅调整视觉布局，不修改 Vue 挂载、会员判断、价格和购买逻辑。
===================================================== */
#vips {
    color: #303747;
    padding-bottom: 48px;
}

#vips > .vip-top {
    padding: 1px 0 0;
}

#vips > .vip-top > .content-area.wrapper,
#vips > .vip-page.wrapper {
    width: min(1200px, calc(100% - 36px));
    max-width: 1200px;
    margin-left: auto;
    margin-right: auto;
    box-sizing: border-box;
}

#vips .vip-user-status {
    position: relative;
    overflow: hidden;
    margin: 22px 0 12px;
    padding: 17px 22px;
    border: 1px solid #dce6f8;
    border-radius: 18px;
    background:
        radial-gradient(circle at 100% 0%, rgba(121, 164, 255, .18), transparent 34%),
        linear-gradient(115deg, #f7faff 0%, #eef4ff 58%, #f8f5ff 100%);
    box-shadow: 0 7px 22px rgba(57, 86, 145, .075);
}

#vips .vip-user-status::before {
    content: "";
    position: absolute;
    left: 0;
    top: 15px;
    bottom: 15px;
    width: 4px;
    border-radius: 0 5px 5px 0;
    background: linear-gradient(180deg, #5598ed, #9275dc);
}

#vips .vip-user-status-inner {
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 0;
}

#vips .vip-user-avatar {
    width: 48px;
    height: 48px;
    font-size: 22px;
    color: #fff;
    background:
        radial-gradient(circle at 28% 20%, rgba(255,255,255,.30), transparent 36%),
        linear-gradient(145deg, #4f8df5 0%, #3568d8 54%, #7049c8 100%);
    border: 1px solid rgba(49, 88, 177, .34);
    box-shadow: inset 0 1px 0 rgba(255,255,255,.32), 0 5px 14px rgba(58, 96, 190, .28);
}

#vips .vip-user-info {
    flex: 1;
    min-width: 0;
    color: #53627b;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.75;
    overflow-wrap: anywhere;
}

#vips .vip-user-info > span,
#vips .vip-user-info > div {
    display: block;
}

#vips .vip-user-info > div {
    color: #40516d;
}

#vips .vip-user-info strong {
    display: inline-block;
    margin: 0 3px;
    color: #bf812a;
    font-size: 15px;
}

#vips .vip-page-intro {
    padding: 31px 16px 24px;
}

#vips .vip-intro-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 60px;
    height: 60px;
    margin: 0 auto 11px;
    border: 1px solid #f0dfbd;
    border-radius: 20px;
    background: linear-gradient(145deg, #fff8e9, #fff0d2);
    box-shadow: 0 7px 18px rgba(190, 144, 65, .12);
    font-size: 31px;
}

#vips .vip-page-intro h2 {
    margin: 3px 0 9px;
    color: #28334a;
    font-size: clamp(22px, 2.6vw, 28px);
    letter-spacing: .02em;
    line-height: 1.35;
}

#vips .vip-page-intro p {
    max-width: 650px;
    margin: 0 auto;
    color: #7d8798;
    line-height: 1.75;
}

#vips .vip-promo-panel {
    margin: 9px 0 25px;
    padding: 21px 24px;
    border-radius: 17px;
}

#vips .vip-promo-title {
    margin-bottom: 7px;
    font-size: 20px;
    letter-spacing: .02em;
}

#vips .vip-promo-description {
    font-size: 14px;
    line-height: 1.65;
}

#vips .vip-list {
    gap: 22px;
    align-items: stretch;
}

#vips .vip-list-in {
    display: flex;
    flex-direction: column;
    height: 100%;
    min-height: 100%;
    padding: 26px 22px 22px;
    border: 1px solid #e9edf4;
    border-top-width: 4px;
    border-radius: 19px;
    box-shadow: 0 8px 26px rgba(34, 51, 84, .065);
}

#vips .vip-list-in:hover {
    transform: translateY(-4px);
    box-shadow: 0 15px 34px rgba(34, 51, 84, .11);
}

#vips .vip-card-heading {
    min-height: 61px;
    padding-right: 94px;
}

#vips .vip-card-title {
    gap: 9px;
    font-size: 20px;
}

#vips .vip-card-icon {
    font-size: 24px;
}

#vips .vip-card-duration {
    margin-top: 7px;
    color: #929bad;
    font-size: 12px;
}

#vips .vip-price-area {
    min-height: 93px;
    margin: 19px 0 15px;
}

#vips .vip-price-current {
    font-size: 40px;
    letter-spacing: -.035em;
}

#vips .vip-saving {
    margin-top: 8px;
    padding: 6px 12px;
}

#vips .vip-weekend-hint {
    margin-top: 9px;
    color: #7583a8;
    line-height: 1.55;
}

#vips .vip-card-countdown {
    min-height: 44px;
    margin: 11px 0 18px;
    padding: 10px 12px;
}

#vips .vip-countdown-heading {
    font-size: 12px;
}

#vips .vip-countdown-time {
    font-size: 14px;
}

#vips .vip-card-benefits {
    flex: 1 0 auto;
    min-height: 170px;
    padding-top: 8px;
}

#vips .vip-benefit-item {
    gap: 9px;
    margin: 11px 0;
    color: #596477;
    font-size: 13px;
    line-height: 1.65;
}

#vips .vip-benefit-check {
    width: 18px;
    height: 18px;
    margin-top: 2px;
}

#vips .vip-card-action {
    margin-top: auto;
    padding-top: 17px;
}

#vips .vip-buy-button {
    min-height: 47px;
    border-radius: 13px;
    font-size: 15px;
    letter-spacing: .02em;
    box-shadow: 0 5px 13px rgba(35, 70, 120, .12);
}

#vips .vip-card-badge {
    top: 15px;
    right: 15px;
    min-height: 26px;
    padding: 6px 12px;
}

#vips .vip-notice,
#vips .vip-faq,
#vips .vip-support-section {
    margin-top: 28px;
}

#vips .vip-notice {
    padding: 23px 25px;
    border: 1px solid #e9edf3;
    border-radius: 17px;
    background: linear-gradient(145deg, #fbfcff, #f7f9fd);
    box-shadow: 0 6px 20px rgba(34, 51, 84, .035);
}

#vips .vip-notice-title,
#vips .vip-section-title {
    display: flex;
    align-items: center;
    gap: 9px;
    color: #303c53;
    font-size: 18px;
    font-weight: 850;
}

#vips .vip-notice-content p {
    margin: 9px 0;
    color: #707b8e;
    font-size: 13px;
    line-height: 1.85;
}

#vips .vip-faq-item {
    margin-bottom: 11px;
    padding: 16px 19px;
    border-color: #e9edf3;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(34, 51, 84, .025);
    transition: border-color .2s ease, box-shadow .2s ease;
}

#vips .vip-faq-item[open] {
    border-color: #cfdaf0;
    box-shadow: 0 6px 18px rgba(55, 86, 143, .07);
}

#vips .vip-faq-item summary {
    padding-right: 28px;
    line-height: 1.6;
}

#vips .vip-faq-answer {
    color: #707b8e;
    line-height: 1.85;
}

#vips .vip-support-list {
    gap: 12px;
}

#vips .vip-support-item {
    padding: 14px 16px;
    border-color: #edf0f5;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(34, 51, 84, .025);
}

#vips .vip-support-name {
    color: #53627b;
}

#vips .vip-support-message {
    color: #7c8798;
    line-height: 1.6;
}

@media (min-width: 769px) and (max-width: 1024px) {
    #vips .vip-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    #vips .vip-card-vip3 {
        grid-column: 1 / -1;
        width: calc(50% - 11px);
        justify-self: center;
    }
}

@media (max-width: 768px) {
    #vips > .vip-top > .content-area.wrapper,
    #vips > .vip-page.wrapper {
        width: calc(100% - 28px);
    }

    #vips .vip-user-status {
        margin: 15px 0 8px;
        padding: 15px 16px 15px 18px;
        border-radius: 15px;
    }

    #vips .vip-user-avatar {
        width: 43px;
        height: 43px;
        font-size: 20px;
    }

    #vips .vip-user-info {
        font-size: 13px;
    }

    #vips .vip-page-intro {
        padding: 25px 8px 19px;
    }

    #vips .vip-intro-icon {
        width: 53px;
        height: 53px;
        border-radius: 17px;
        font-size: 27px;
    }

    #vips .vip-page-intro h2 {
        font-size: 21px;
    }

    #vips .vip-page-intro p {
        font-size: 13px;
    }

    #vips .vip-promo-panel {
        margin: 8px 0 19px;
        padding: 18px 14px;
        border-radius: 15px;
    }

    #vips .vip-promo-title {
        font-size: 18px;
    }

    #vips .vip-promo-description {
        font-size: 12px;
    }

    #vips .vip-list {
        gap: 15px;
    }

    #vips .vip-list-in {
        min-height: 0;
        padding: 22px 18px 19px;
        border-radius: 16px;
    }

    #vips .vip-card-heading {
        min-height: 54px;
    }

    #vips .vip-price-area {
        min-height: 0;
        margin: 17px 0 13px;
    }

    #vips .vip-price-current {
        font-size: 36px;
    }

    #vips .vip-card-benefits {
        min-height: 0;
    }

    #vips .vip-card-action {
        padding-top: 12px;
    }

    #vips .vip-notice {
        margin-top: 22px;
        padding: 19px 17px;
    }

    #vips .vip-faq,
    #vips .vip-support-section {
        margin-top: 23px;
    }

    #vips .vip-section-title {
        font-size: 17px;
    }

    #vips .vip-support-list {
        grid-template-columns: 1fr;
        gap: 9px;
    }
}

@media (max-width: 380px) {
    #vips > .vip-top > .content-area.wrapper,
    #vips > .vip-page.wrapper {
        width: calc(100% - 22px);
    }

    #vips .vip-user-status-inner {
        gap: 11px;
    }

    #vips .vip-user-avatar {
        width: 39px;
        height: 39px;
    }

    #vips .vip-card-heading {
        padding-right: 83px;
    }

    #vips .vip-card-title {
        font-size: 18px;
    }

    #vips .vip-price-current {
        font-size: 33px;
    }
}



/* =====================================================
   周末特价展示重构：原价 / 工作日特价 / 可省金额一眼可见
===================================================== */
#vips .vip-price-area:has(.vip-weekend-deal) {
    min-height: 0;
}

#vips .vip-weekend-current-label {
    margin: 0 0 2px 2px;
    color: #8b95a7;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .02em;
}

#vips .vip-weekend-current-line {
    min-height: 48px;
    align-items: baseline;
}

#vips .vip-weekend-current-line .vip-price-current {
    color: #7b8495;
    font-size: 34px;
}

#vips .vip-weekend-deal {
    position: relative;
    overflow: hidden;
    margin-top: 10px;
    padding: 12px 13px 11px;
    border: 1px solid #f2d39a;
    border-radius: 13px;
    background:
        radial-gradient(circle at 100% 0%, rgba(255, 221, 142, .38), transparent 43%),
        linear-gradient(120deg, #fff9e9 0%, #fff1d6 53%, #fff7e9 100%);
    box-shadow: inset 0 1px 0 rgba(255,255,255,.9), 0 4px 13px rgba(190, 135, 46, .08);
    transition: border-color .25s ease, background .25s ease, box-shadow .25s ease, transform .25s ease;
}

#vips .vip-weekend-deal::after {
    content: "";
    position: absolute;
    top: -35px;
    right: -27px;
    width: 88px;
    height: 88px;
    border: 1px solid rgba(218, 161, 67, .18);
    border-radius: 50%;
    box-shadow: 0 0 0 10px rgba(218, 161, 67, .045), 0 0 0 21px rgba(218, 161, 67, .035);
    pointer-events: none;
}

#vips .vip-weekend-deal-head,
#vips .vip-weekend-deal-price-row {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

#vips .vip-weekend-deal-label {
    color: #93651f;
    font-size: 12px;
    font-weight: 850;
    letter-spacing: .02em;
}

#vips .vip-weekend-deal-state {
    flex-shrink: 0;
    padding: 3px 7px;
    border-radius: 999px;
    color: #a16b1d;
    background: rgba(255,255,255,.76);
    border: 1px solid rgba(220, 176, 94, .42);
    font-size: 10px;
    font-weight: 800;
}

#vips .vip-weekend-deal-price-row {
    justify-content: flex-start;
    align-items: baseline;
    gap: 2px;
    margin-top: 1px;
}

#vips .vip-weekend-deal-currency {
    color: #d17b25;
    font-size: 18px;
    font-weight: 900;
}

#vips .vip-weekend-deal-price {
    color: #d94e31;
    font-size: 34px;
    font-weight: 950;
    line-height: 1.15;
    letter-spacing: -.04em;
    font-variant-numeric: tabular-nums;
    text-shadow: 0 2px 0 rgba(255,255,255,.8);
}

#vips .vip-weekend-deal-suffix {
    margin-left: 5px;
    color: #987747;
    font-size: 11px;
    font-weight: 700;
}

#vips .vip-weekend-saving-note {
    position: relative;
    z-index: 1;
    display: inline-flex;
    align-items: center;
    margin-top: 5px;
    padding: 4px 9px;
    border-radius: 7px;
    color: #bd4a32;
    background: rgba(255,255,255,.78);
    border: 1px dashed rgba(220, 112, 70, .35);
    font-size: 11px;
    font-weight: 850;
}

#vips .vip-weekend-saving-note.is-unlocked {
    color: #24784f;
    background: #edfff4;
    border-color: rgba(55, 166, 105, .36);
}

#vips .vip-weekend-hint {
    margin-top: 8px;
    color: #77849b;
    font-size: 11px;
    line-height: 1.55;
}

#vips .vip-cut-button {
    min-height: 44px;
    margin-top: 10px;
    padding: 10px 11px;
    border-color: #efad72;
    color: #a94325;
    background: linear-gradient(110deg, #fff2df 0%, #ffd6b6 48%, #ffedd8 100%);
    box-shadow: 0 5px 15px rgba(213, 105, 53, .15), inset 0 1px 0 rgba(255,255,255,.88);
    font-size: 12px;
    line-height: 1.4;
}

#vips .vip-weekend-deal.is-unlocked {
    border-color: #9bd7b4;
    background: linear-gradient(120deg, #effff5, #e7f8ef 55%, #f4fff8);
    box-shadow: 0 5px 16px rgba(54, 155, 99, .10), inset 0 1px 0 rgba(255,255,255,.92);
    transform: translateY(-1px);
}

#vips .vip-weekend-deal.is-unlocked .vip-weekend-deal-label,
#vips .vip-weekend-deal.is-unlocked .vip-weekend-deal-currency,
#vips .vip-weekend-deal.is-unlocked .vip-weekend-deal-price {
    color: #218052;
}

#vips .vip-weekend-deal.is-unlocked .vip-weekend-deal-state {
    color: #187347;
    background: #fff;
    border-color: #a9dfbf;
}

#vips .vip-weekend-deal.is-unlocked .vip-weekend-saving-note {
    color: #24784f;
    background: #fff;
    border-color: #a9dfbf;
}

#vips .vip-list-in.vip-cut-unlocked .vip-weekend-current-label {
    color: #278458;
}

#vips .vip-list-in.vip-cut-unlocked .vip-weekend-current-line .vip-price-current {
    color: #e64f35;
}

@media (max-width: 768px) {
    #vips .vip-weekend-deal {
        padding: 11px 12px 10px;
    }
    #vips .vip-weekend-deal-price {
        font-size: 32px;
    }
    #vips .vip-cut-button {
        font-size: 12px;
    }
}

@media (max-width: 380px) {
    #vips .vip-weekend-deal-label {
        font-size: 11px;
    }
    #vips .vip-weekend-deal-price {
        font-size: 30px;
    }
    #vips .vip-weekend-deal-suffix {
        font-size: 10px;
    }
    #vips .vip-cut-button {
        padding-left: 8px;
        padding-right: 8px;
        font-size: 11px;
    }
}

</style>

<script>
(function () {
    'use strict';

    /*
     * 周末砍价：每个套餐独立更新价格，不改动 B2 原生支付入口。
     * 点击后更新卡片 data-current-price，购买按钮会读取最新价格。
     */
    var celebration = document.getElementById('vipCelebration');
    var celebrationDesc = document.getElementById('vipCelebrationDesc');
    var celebrationPrice = document.getElementById('vipCelebrationPrice');
    var celebrationSaving = document.getElementById('vipCelebrationSaving');
    var fireworksLayer = document.getElementById('vipFireworksLayer');
    var audioContext = null;
    var celebrationTimer = null;
    var fireworksCleanupTimer = null;

/* =========================================================
 * 【自定义砍价成功音效】
 * 主音频：GitHub oni.mp3
 * 备用音频：/wp-content/themes/mygalgame2/img/oni.mp3
 * 音量：0.8（范围 0.0 - 1.0）
 * 播放时长：3 秒，可自行修改
 * ========================================================= */

var cutSuccessAudioSources = [
    'https://raw.githubusercontent.com/719729765/Tv-DanMu-VIP/refs/heads/main/oni.mp3',
    '/wp-content/themes/b2/img/oni.mp3'
];

var cutSuccessAudio = new Audio();
var cutSuccessAudioIndex = 0;
var cutSuccessAudioDuration = 3;
var cutSuccessAudioStopTimer = null;

cutSuccessAudio.preload = 'auto';
cutSuccessAudio.volume = 0.8;

function loadCutSuccessAudio(index) {
    cutSuccessAudioIndex = index;
    cutSuccessAudio.src = cutSuccessAudioSources[index];
    cutSuccessAudio.load();
}

cutSuccessAudio.addEventListener('error', function () {
    if (cutSuccessAudioIndex < cutSuccessAudioSources.length - 1) {
        loadCutSuccessAudio(cutSuccessAudioIndex + 1);
    }
});

// 默认加载主音频
loadCutSuccessAudio(0);

function playCutSuccessSound() {
    try {
        if (cutSuccessAudioStopTimer) {
            clearTimeout(cutSuccessAudioStopTimer);
            cutSuccessAudioStopTimer = null;
        }

        cutSuccessAudio.pause();
        cutSuccessAudio.currentTime = 0;

        cutSuccessAudio.play().then(function () {
            cutSuccessAudioStopTimer = setTimeout(function () {
                cutSuccessAudio.pause();
                cutSuccessAudio.currentTime = 0;
                cutSuccessAudioStopTimer = null;
            }, cutSuccessAudioDuration * 1000);
        }).catch(function () {
            if (cutSuccessAudioIndex < cutSuccessAudioSources.length - 1) {
                loadCutSuccessAudio(cutSuccessAudioIndex + 1);
                cutSuccessAudio.play().then(function () {
                    cutSuccessAudioStopTimer = setTimeout(function () {
                        cutSuccessAudio.pause();
                        cutSuccessAudio.currentTime = 0;
                        cutSuccessAudioStopTimer = null;
                    }, cutSuccessAudioDuration * 1000);
                }).catch(function (error) {
                    console.warn('备用砍价音效播放失败：', error);
                });
            }
        });
    } catch (error) {
        console.warn('砍价音效异常：', error);
    }
}

    function launchVipCutSlash(card) {
        if (!card) return;
        var oldSlash = card.querySelector('.vip-cut-slash');
        if (oldSlash && oldSlash.parentNode) oldSlash.parentNode.removeChild(oldSlash);
        var slash = document.createElement('span');
        slash.className = 'vip-cut-slash';
        slash.setAttribute('aria-hidden', 'true');
        card.appendChild(slash);
        window.setTimeout(function () {
            if (slash.parentNode) slash.parentNode.removeChild(slash);
        }, 900);
    }

    function launchVipFireworks() {
        if (!fireworksLayer) return;
        fireworksLayer.innerHTML = '';

        var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reducedMotion) return;

        var flash = document.createElement('i');
        flash.className = 'vip-screen-flash';
        fireworksLayer.appendChild(flash);

        // 五个错落的烟花点，比原来整屏同时炸开更有节奏，也减少粒子数量。
        var bursts = [
            { x: 16, y: 25 }, { x: 50, y: 15 }, { x: 84, y: 25 },
            { x: 25, y: 61 }, { x: 75, y: 61 }
        ];
        bursts.forEach(function (burst, burstIndex) {
            for (var i = 0; i < 22; i++) {
                var particle = document.createElement('i');
                var angle = (Math.PI * 2 * i) / 22 + (Math.random() * .08);
                var distance = 62 + Math.random() * 112;
                particle.className = 'vip-firework-particle';
                if (i % 6 === 0) particle.className += ' is-star';
                else if (i % 4 === 0) particle.className += ' is-glitter';
                particle.style.setProperty('--x', burst.x + '%');
                particle.style.setProperty('--y', burst.y + '%');
                particle.style.setProperty('--dx', Math.cos(angle) * distance + 'px');
                particle.style.setProperty('--dy', Math.sin(angle) * distance + 'px');
                particle.style.setProperty('--hue', String([39, 48, 330, 285, 48][burstIndex]));
                particle.style.setProperty('--size', (3 + Math.random() * 4) + 'px');
                particle.style.animationDelay = (burstIndex * .15 + Math.random() * .08) + 's';
                fireworksLayer.appendChild(particle);
            }
        });

        // 彩纸采用少量金、粉、紫色系，避免原版满屏随机彩虹色太杂。
        for (var j = 0; j < 76; j++) {
            var confetti = document.createElement('i');
            confetti.className = 'vip-confetti' + (j % 5 === 0 ? ' is-ribbon' : '');
            confetti.style.setProperty('--x', Math.random() * 100 + '%');
            confetti.style.setProperty('--w', (4 + Math.random() * 5) + 'px');
            confetti.style.setProperty('--h', (8 + Math.random() * 12) + 'px');
            confetti.style.setProperty('--hue', String([38, 345, 285, 18, 48][j % 5] + Math.floor(Math.random() * 12 - 6)));
            confetti.style.setProperty('--duration', (3.3 + Math.random() * 1.8) + 's');
            confetti.style.setProperty('--delay', (Math.random() * .55) + 's');
            confetti.style.setProperty('--drift', (Math.random() * 220 - 110) + 'px');
            confetti.style.setProperty('--spin', (Math.random() * 900 - 450) + 'deg');
            fireworksLayer.appendChild(confetti);
        }

        // 少量星芒围绕主体闪烁，增加前后层次。
        for (var k = 0; k < 16; k++) {
            var twinkle = document.createElement('i');
            twinkle.className = 'vip-twinkle';
            twinkle.textContent = k % 2 === 0 ? '✦' : '✧';
            twinkle.style.setProperty('--x', (8 + Math.random() * 84) + '%');
            twinkle.style.setProperty('--y', (12 + Math.random() * 72) + '%');
            twinkle.style.setProperty('--size', (12 + Math.random() * 15) + 'px');
            twinkle.style.setProperty('--delay', (Math.random() * .8) + 's');
            fireworksLayer.appendChild(twinkle);
        }

        if (fireworksCleanupTimer) window.clearTimeout(fireworksCleanupTimer);
        fireworksCleanupTimer = window.setTimeout(function () {
            if (fireworksLayer) fireworksLayer.innerHTML = '';
        }, 5900);
    }

    function showCutCelebration(packageName, promoPrice, normalPrice, saving) {
        if (celebrationDesc) {
            celebrationDesc.textContent = '「' + packageName + '」已解锁周末专属优惠，现在也能享受工作日特价！';
        }
        if (celebrationPrice) celebrationPrice.textContent = '¥' + promoPrice;
        if (celebrationSaving) {
            var savingValue = saving || String(Math.round((Number(normalPrice) - Number(promoPrice)) * 100) / 100);
            celebrationSaving.textContent = '¥' + savingValue;
        }
        if (celebration) {
            celebration.classList.remove('is-active');
            void celebration.offsetWidth;
            celebration.classList.add('is-active');
            celebration.setAttribute('aria-hidden', 'false');
        }
        launchVipFireworks();
        playCutSuccessSound();
        try {
            if (navigator.vibrate) navigator.vibrate([22, 35, 55]);
        } catch (error) {}
        if (celebrationTimer) window.clearTimeout(celebrationTimer);
        celebrationTimer = window.setTimeout(closeCutCelebration, 5300);
    }

    // 手动关闭与原有自动消失共用同一收尾逻辑，避免弹窗/粒子残留。
    function closeCutCelebration() {
        if (celebrationTimer) {
            window.clearTimeout(celebrationTimer);
            celebrationTimer = null;
        }
        if (celebration) {
            celebration.classList.remove('is-active');
            celebration.setAttribute('aria-hidden', 'true');
        }
        if (fireworksCleanupTimer) {
            window.clearTimeout(fireworksCleanupTimer);
            fireworksCleanupTimer = null;
        }
        if (fireworksLayer) fireworksLayer.innerHTML = '';
    }

    // 右上角叉号：点击后立即关闭，不改变砍价成功状态和已解锁价格。
    document.addEventListener('click', function (event) {
        var closeButton = event.target && event.target.closest
            ? event.target.closest('#vipCelebrationClose')
            : null;
        if (!closeButton) return;
        event.preventDefault();
        event.stopPropagation();
        closeCutCelebration();
    }, true);

    /*
     * 使用事件委托：即使 B2/Vue 在页面加载后更新会员卡片，
     * 砍价按钮仍然可以响应，不依赖初始化时的按钮查询结果。
     */
    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || !target.closest) return;

        var button = target.closest('#vips [data-vip-cut]');
        if (!button) return;

        event.preventDefault();
        event.stopPropagation();

        var card = button.closest('.vip-list-in');
        if (!card || button.getAttribute('data-used') === '1') return;

        var promoPrice = card.getAttribute('data-promo-price');
        var normalPrice = card.getAttribute('data-normal-price');
        var saving = card.getAttribute('data-saving');
        var packageName = card.getAttribute('data-package-name') || '会员套餐';

        if (!promoPrice || !normalPrice) {
            console.error('[VIP砍价] 套餐价格数据缺失，无法解锁优惠。');
            return;
        }

        // 点击瞬间先给卡片一记斩击扫光，再更新价格；B2 原生购买入口保持不变。
        button.classList.add('is-cutting');
        launchVipCutSlash(card);
        card.setAttribute('data-current-price', promoPrice);
        card.classList.add('vip-cut-unlocked');

        var currentPrice = card.querySelector('.vip-price-current');
        var oldPrice = card.querySelector('.vip-weekend-price-old');
        var divider = card.querySelector('.vip-weekend-price-divider');
        var savingBadge = card.querySelector('[data-vip-saving]');
        var currentLabel = card.querySelector('[data-vip-current-label]');
        var dealPanel = card.querySelector('[data-vip-weekend-deal]');
        var dealState = card.querySelector('[data-vip-deal-state]');

        if (currentPrice) currentPrice.textContent = promoPrice;
        if (oldPrice) {
            oldPrice.textContent = '￥' + normalPrice;
            oldPrice.style.display = 'inline';
        }
        if (divider) divider.style.display = 'inline';
        if (currentLabel) currentLabel.textContent = '已解锁工作日特价';
        if (dealPanel) dealPanel.classList.add('is-unlocked');
        if (dealState) dealState.textContent = '✓ 特价已解锁';
        if (savingBadge) {
            savingBadge.textContent = '✓ 已为你省下 ￥' + saving;
            savingBadge.classList.add('is-unlocked');
        }

        button.setAttribute('data-used', '1');
        button.disabled = true;
        button.classList.add('is-success');
        button.textContent = '✓ 已解锁 ￥' + promoPrice + ' 工作日特价';

        showCutCelebration(packageName, promoPrice, normalPrice, saving);

        window.setTimeout(function () {
            button.classList.add('is-leaving');
            window.setTimeout(function () {
                if (button.parentNode) button.parentNode.removeChild(button);
            }, 380);
        }, 900);
    }, true);


})();
</script>



<!-- 独立倒计时：与砍价/庆祝动画脚本分离，避免其他脚本提前 return 影响计时 -->
<script>
(function () {
    'use strict';

    // 截止时间由 WordPress 时区在服务端计算，统一使用 Unix 毫秒时间戳。
    var targetTime = Number(<?php echo (int) $vip_countdown_timestamp; ?>);
    var reloadScheduled = false;
    var timerId = null;

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function updateVipCountdown() {
        // 每次重新查询节点，兼容 Vue 延迟挂载或重新渲染会员卡片。
        var elements = document.querySelectorAll('#vips [data-vip-countdown]');
        if (!elements.length) {
            return; // 不终止定时器，下一秒继续寻找节点。
        }

        var distance = targetTime - Date.now();

        if (!Number.isFinite(targetTime) || targetTime <= 0) {
            elements.forEach(function (element) {
                element.textContent = '倒计时暂不可用';
            });
            return;
        }

        if (distance <= 0) {
            elements.forEach(function (element) {
                element.textContent = '价格切换中...';
            });

            if (!reloadScheduled) {
                reloadScheduled = true;
                window.setTimeout(function () {
                    window.location.reload();
                }, 1500);
            }
            return;
        }

        // 先向上取整，避免剩余不足一秒时提前显示 00。
        var totalSeconds = Math.ceil(distance / 1000);
        var days = Math.floor(totalSeconds / 86400);
        var hours = Math.floor((totalSeconds % 86400) / 3600);
        var minutes = Math.floor((totalSeconds % 3600) / 60);
        var seconds = totalSeconds % 60;

        var result = (days > 0 ? days + '天 ' : '') +
            pad(hours) + ':' + pad(minutes) + ':' + pad(seconds);

        elements.forEach(function (element) {
            if (element.textContent !== result) {
                element.textContent = result;
            }
        });
    }

    function startCountdown() {
        updateVipCountdown();
        if (timerId === null) {
            timerId = window.setInterval(updateVipCountdown, 1000);
        }
    }

    // 脚本独立初始化；页面隐藏后恢复时立即校准，不依赖定时器补帧。
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startCountdown, { once: true });
    } else {
        startCountdown();
    }

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            updateVipCountdown();
        }
    });
    window.addEventListener('pageshow', updateVipCountdown);
})();
</script>

<?php get_footer(); ?>
