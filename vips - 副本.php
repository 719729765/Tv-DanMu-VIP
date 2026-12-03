<?php
/**
 * VIP页面
 */
get_header();
?>
<div id="vips" v-cloak>
    <div class="vip-top">
        <div class="content-area wrapper">
            <!-- 限时活动提醒 -->
            <div class="vip-alert b2-radius box" style="background:#fffbe6;padding:10px 15px;text-align:center;margin-top:25px;margin-bottom:15px;border:1px solid #f1c40f;color:#c0392b;font-weight:bold;">
                🎉 温馨提示！畅玩卡 / 终身卡 限时特价中 🔥
                <span id="countdown" style="margin-left:8px;">倒计时 00:00:00</span>
            </div>
            <style>
                .vip-mini-countdown{display:inline-block;margin-left:3px;padding:1px 4px;border-radius:3px;background:#fff0f0;color:#e53935!important;font-size:10px!important;font-weight:bold;line-height:1.4;vertical-align:1px;white-space:nowrap;}
            </style>
            <script>
            (function(){
                var K='sky_vip_countdown_end',D=2592000000/10*10; // 3天
                function update(){
                    var n=Date.now(),e=+localStorage.getItem(K);
                    if(!e||isNaN(e)||n>=e){e=n+259200000;localStorage.setItem(K,e);}
                    var s=Math.ceil((e-n)/1000),
                        t=Math.floor(s/86400)+'天'+Math.floor(s%86400/3600)+'时'+Math.floor(s%3600/60)+'分'+s%60+'秒';
                    var top=document.getElementById('countdown');
                    if(top)top.textContent='特价限时还剩 '+t;
                    document.querySelectorAll('.vip-mini-countdown').forEach(function(el){el.textContent=t;});
                }
                update();setInterval(update,1000);
            })();
            </script>

            <?php do_action('b2_vip_page_top'); ?>

            <div class="vip-current" v-if="data.user">
                <span v-if="data.user=='guest'"><?php echo __('您当前为游客，请登录以后操作','b2'); ?></span>
                <span v-else-if="!data.user.vip.lv"><?php echo __('您当前为普通用户，推荐加入订阅！','b2'); ?></span>
                <div v-else>
                    <?php echo sprintf(__('您当前为%s用户，有效期至：%s','b2'),'<span v-html="data.user.vip.icon"></span>','<span v-text="data.user.time === \'long\' ? \''.__('终身','b2').'\' : data.user.time"></span>'); ?>
                </div>
                <span id="latest-purchase" style="color:#388e3c;font-weight:normal;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    <?php
                    $danmu_data=B2Danmu_allinfo_data([]);
                    if(!empty($danmu_data)){
                        $latest=$danmu_data[0];
                        $allowed_tags=['strong'=>[],'b'=>[],'em'=>[],'i'=>[],'br'=>[],'span'=>['style'=>[]]];
                        $answer=wp_kses($latest['answer'],$allowed_tags);
                        echo "刚刚又有<strong>{$answer}</strong>！";
                    }else{
                        echo "暂无最新购买信息";
                    }
                    ?>
                </span>
            </div>
        </div>
    </div>

    <div class="content-area vip-page wrapper">
        <main id="main" class="site-main b2-radius" ref="vips">
            <div class="vip-list">
                <div class="vip-item" v-for="(item,index) in data.data">
                    <div class="vip-list-in box b2-radius" style="border:2px dashed #e91e63;">
                        <h2 v-text="item.name" :style="'color:'+item.color"></h2>


                        <div class="vip-price">
                            <div class="vip-price-money"><?php echo B2_MONEY_SYMBOL; ?><span v-text="item.price"></span></div>
                            <div class="vip-price-day">/
                                <span v-if="item.time>0">{{item.time}}<?php echo __('天','b2'); ?></span>
                                <span v-else><?php echo __('终身','b2'); ?></span>
                            </div>
                        </div>

                        <div class="vip-row">
                            <ul>
                                <li :class="['vip-allow',{'allow':m.role==1}]" v-if="item.more.length>0" v-for="(m,_i) in item.more" :key="_i">
                                    <div><span v-text="m.text"></span></div>
                                    <div>
                                        <span v-if="m.role==1"><?php echo b2_get_icon('b2-check-line'); ?></span>
                                        <span v-else><?php echo b2_get_icon('b2-close-line'); ?></span>
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div class="vip-buy">
                            <button @click="join('vip'+index,item.name,item.price)">
                                <span v-if="item.allow_buy===false"><?php echo __('续签会员','b2'); ?></span>
                                <span v-else><?php echo __('立刻加入','b2'); ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 会员赞助介绍 -->
            <div class="vip-info-module box b2-radius" style="margin-top:25px;padding:20px;background:#fdfdfd;border:1px solid #eee;">
                <h3 style="margin-bottom:10px;color:#2980b9;">为什么推荐加入订阅？</h3>
                <ul style="line-height:1.8;font-size:15px;margin-bottom:20px;">
                    <li>✅ 普通用户每天只能下载 10 资源？加入订阅 可无限制下载！</li>
                    <li>✅ 隐藏内容打不开？加入订阅 一键全解锁！</li>
                    <li>✅ 错过限时上新？加入订阅享TG社群资源同步！</li>
                    <li>✅ 模拟器配置太繁琐？VIP享整合包 + 站长指导！</li>
                </ul>

                <h3 style="margin-bottom:10px;color:#2980b9;">💡 我们为什么要开通赞助？</h3>
                <p style="line-height:1.6;font-size:15px;color:#555;">
                    <span style="color:#e74c3c;font-weight:bold;">每一笔 VIP 赞助费用不仅是为了给你更多特权，</span>
                    <span style="color:#d35400;font-weight:bold;">更是支撑我们持续运营的动力：</span><br>
                    - <span style="color:#e67e22;font-weight:bold;">服务器续费与存储成本，每天都在增加</span>；<br>
                    - <span style="color:#e67e22;font-weight:bold;">海量 ROM、整合包和资源更新，需要人力维护与整理</span>；<br>
                    - <span style="color:#e67e22;font-weight:bold;">高速下载和 TG 社群同步，需要稳定网络和带宽保障</span>。<br>
                    <span style="color:#c0392b;font-weight:bold;">支持我们，就是让这个平台能一直健康运行，给你持续、稳定的优质体验！</span>
                </p>

                <h3 style="margin:20px 0 10px;color:#2980b9;">🌟 我们的优势对比同行</h3>
                <p style="line-height:1.6;font-size:15px;color:#555;">
                    很多网站所谓“免费”，<span style="color:#7f8c8d;font-weight:bold;">资源零散、下载慢、跳转广告多</span>。<br>
                    而在本站：<br>
                    - <span style="color:#27ae60;font-weight:bold;">资源覆盖面广</span>，PC、掌机、模拟器整合一站搞定；<br>
                    - <span style="color:#27ae60;font-weight:bold;">下载方式快</span>，支持不限速、高速直链；<br>
                    - <span style="color:#27ae60;font-weight:bold;">更新及时</span>，限时上新、社群同步、整合包第一时间到手；<br>
                    - <span style="color:#27ae60;font-weight:bold;">服务贴心</span>，站长指导+VIP专属福利。<br>
                    <span style="color:#2980b9;font-weight:bold;">选择 VIP，不仅是享受便利，更是支持一个真正用心做资源的平台！</span>
                </p>

                <h3>🔔 常见问题 FAQ</h3>
                <div class="vip-faq-list" @click.stop="showAc($event)">
                    <h4>❓ 终身会员真的值吗？</h4>
                    <p>📌 一次性购买，永久享受：不限速下载、精选ROM合集、独享整合包更新、TG资源推送、站长1V1协助——只要你是真爱模拟玩家，这一单，绝对稳赚不赔。</p>
                </div>
            </div>

            <!-- 行动召唤 -->
            <div class="vip-call-to-action box b2-radius" style="margin-top:30px;text-align:center;padding:25px;background:#fff8f0;border:2px dashed #ffa726;">
                <h2 style="color:#e67e22;">🎮 准备好了吗？</h2>
                <p style="font-size:16px;color:#555;">成为 VIP，开启属于你的PC主机掌机回忆之旅！</p>
                <button @click="join('vip0','限时礼包',25)" style="background:#e67e22;color:#fff;font-size:16px;margin-top:10px;padding:10px 25px;border-radius:5px;">立即加入 · 解锁全部内容</button>
            </div>

            <!-- 爱心支持名录 -->
            <div class="danmu-list" style="margin-top:30px;padding:20px;background:#fff7e6;border:2px solid #ff9800;border-radius:10px;">
                <h3 style="color:#d32f2f;font-weight:bold;font-size:18px;margin-bottom:15px;display:flex;align-items:center;gap:12px;">
                    ❤️ 爱心支持名录 - 感谢以下玩家对本站的支持！！
                    <span id="latest-purchase" style="color:#388e3c;font-weight:normal;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        <?php
                        if(!empty($danmu_data)){
                            $latest=$danmu_data[0];
                            $allowed_tags=['strong'=>[],'b'=>[],'em'=>[],'i'=>[],'br'=>[],'span'=>['style'=>[]]];
                            $answer=wp_kses($latest['answer'],$allowed_tags);
                            echo "刚刚又有<strong>{$answer}</strong>！";
                        }else{
                            echo "暂无最新购买信息";
                        }
                        ?>
                    </span>
                </h3>

                <?php
                foreach($danmu_data as $item){
                    $user_name=esc_html($item['user_id_name']);
                    $allowed_tags=['strong'=>[],'b'=>[],'em'=>[],'i'=>[],'br'=>[],'span'=>['style'=>[]]];
                    $answer=wp_kses($item['answer'],$allowed_tags);
                    $answer_lower=mb_strtolower($answer);
                    $tags=['冲锋陷阵勇士⚔️','暗夜游侠🌙','游戏狂魔🎮','萌新小白🐣','潜伏王者👑'];
                    if(strpos($answer_lower,'终极')!==false)$tag='终极Boss🔥';
                    elseif(strpos($answer_lower,'硬核')!==false)$tag='硬核老司机🚀';
                    elseif(strpos($answer_lower,'新人')!==false)$tag='萌新小白🐣';
                    elseif(strpos($answer_lower,'vip')!==false)$tag='VIP贵宾🥇';
                    elseif(strpos($answer_lower,'秒杀')!==false)$tag='秒杀王🕐';
                    elseif(strpos($answer_lower,'豪掷')!==false)$tag='土豪大佬💰';
                    else $tag=$tags[array_rand($tags)];
                ?>
                    <div class="danmu-item" style="display:flex;align-items:center;background:#fff;border:1px solid #ffd180;border-radius:8px;padding:10px 12px;margin-bottom:10px;">
                        <div style="text-align:left;flex:1;min-width:0;">
                            <div style="margin-bottom:5px;">
                                <span style="background:#ff5722;color:#fff;font-size:12px;padding:2px 6px;border-radius:4px;margin-right:6px;"><?php echo esc_html($tag); ?></span>
                                <strong style="color:#e65100;"><?php echo $user_name; ?></strong>
                            </div>
                            <div style="color:#333;font-size:14px;line-height:1.4;"><?php echo $answer; ?></div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </main>
    </div>
</div>
<?php get_footer(); ?>