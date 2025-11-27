<?php
add_action('wp_enqueue_scripts', 'donation_cards_enqueue_styles');
function donation_cards_enqueue_styles() {
    $plugin_url = plugin_dir_url(__FILE__);
    wp_enqueue_style('donation-cards-style', $plugin_url . 'css/donations.css', [], '1.0');
}
add_action('wp_enqueue_scripts', 'team_cards_enqueue_styles');
function team_cards_enqueue_styles() {
    $plugin_url = plugin_dir_url(__FILE__);
    wp_enqueue_style('team-cards-style', $plugin_url . 'css/teams.css', [], '1.0');
}
add_shortcode('display_donations', 'donation_cards_shortcode');
function donation_cards_shortcode() {
	global $product;
	$display_donations = get_post_meta($product->get_id(),'display_donations',true) == "yes";
	$display_teams = get_post_meta($product->get_id(),'display_teams',true) == "yes";

	if(!$display_donations && !$display_teams){
		return;
	}
	$subdomain = get_post_meta($product->get_id(),'subdomain',true);
	$cause_id = get_post_meta($product->get_id(),'cause_id',true);
	if(!$cause_id){
		$cause = get_post_meta($product->get_id(),'cause',true);
		$cause_id = tcf_get_campaign_cause_id($subdomain,$cause);
		update_post_meta($product->get_id(),'cause_id',$cause_id);
	}
	ob_start(); ?>
<script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>

 <div class="tab-container">


 <div class="tabs">
	 <?php if($display_donations){ ?>
    <div class="tab active" data-tab="donations">Recent Donations</div>
	 <?php } ?>
			<?php if( $display_teams) { ?>

    <div class="tab" data-tab="teams">Teams</div>
	 <?php } ?>
  </div>

<?php if($display_donations){ ?>

<div class="tab-content active" id="donations">
    <div id="donation-cards"></div>
	
    <div style="text-align: center;">
        <button id="load-more-btn">Load More</button>
    </div>
</div>
    <script>
    (function(){
        const endpoint = 'https://us-central1-tcf-backend-prod.cloudfunctions.net/donations_live/list/<?php echo $subdomain; ?>/<?php echo $cause_id; ?>?per_page=24&order_by=created_at';

        let allDonations = [];
        let currentIndex = 0;
        const batchSize = 12;

        const container = document.getElementById('donation-cards');
        const loadMoreBtn = document.getElementById('load-more-btn');
		fetchMore();
		function fetchMore(last_value){
        fetch(endpoint + (last_value ? '&last_value' + '=' + last_value : ''))
            .then(res => res.json())
            .then(data => {
				console.log(data);
                allDonations = data;
				if(data.length){
                renderNextBatch(data);
				}else{
				 loadMoreBtn.style.display = 'none';

				}
            })
            .catch(err => {
                container.textContent = 'Failed to load donations.';
                console.error(err);
            });
		}
        function renderNextBatch(data) {

            data.forEach(donation => {
                const name = donation.donor_name || 'Anonymous';
                const timestamp = donation.created_at || Date.now();
				const date = moment(timestamp);

				// Compute time difference
				const now = moment();
				const years = now.diff(date, 'years');
				const months = now.diff(date, 'months');
				const weeks = now.diff(date, 'weeks');
				const days = now.diff(date, 'days');
				const hours = now.diff(date, 'hours');
				const minutes = now.diff(date, 'minutes');
				const seconds = now.diff(date, 'seconds');

				
                const card = document.createElement('div');
                card.className = 'donation-card';
				card.dataset.id = donation.created_at;
                const nameEl = document.createElement('div');
                nameEl.className = 'name';
                nameEl.textContent = donation.anonymous ? 'Anonymous' : name;

                const timeEl = document.createElement('div');
                timeEl.className = 'time';
               let displayText = '';

				if (years >= 1) {
					displayText = `${years} year${years !== 1 ? 's' : ''} ago`;
				} else if (months >= 1) {
					displayText = `${months} month${months !== 1 ? 's' : ''} ago`;
				} else if (weeks >= 1) {
					displayText = `${weeks} week${weeks !== 1 ? 's' : ''} ago`;
				} else if(days >= 1){
					displayText = `${days} day${days !== 1 ? 's' : ''} ago`;
				}else if(hours >= 1){
					displayText = `${hours} hour${hours !== 1 ? 's' : ''} ago`;
				}else if(minutes >= 1){
					displayText = `${minutes} minute${minutes !== 1 ? 's' : ''} ago`;

				}else{
					displayText = `${seconds} second${seconds !== 1 ? 's' : ''} ago`;
				}

				timeEl.textContent = displayText;

				// Set tooltip with full date/time
				timeEl.title = date.format('MMMM D, YYYY [at] h:mm A');

                card.appendChild(nameEl);
                card.appendChild(timeEl);
                container.appendChild(card);
            });


//             if (currentIndex >= allDonations.length) {
//                 loadMoreBtn.style.display = 'none';
//             }
        }

        loadMoreBtn.addEventListener('click', () => {
			const donations = jQuery('.donation-card');
			const last_value = donations[donations.length - 1].dataset.id;
			fetchMore(last_value);
		});
    })();
    </script>
<script>
document.querySelectorAll('.tab').forEach(tab => {
  tab.addEventListener('click', () => {
    const target = tab.getAttribute('data-tab');

    // Toggle active tab
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');

    // Toggle active content
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.getElementById(target).classList.add('active');
  });
});
</script>
<?php } ?>
<?php if($display_teams){ ?>
<div class="tab-content" id="teams">
    <div id="team-cards"></div>
    <div style="text-align: center;">
        <button id="load-more-teams-btn">Load More</button>
    </div>
</div>
    <script>
    (function(){
        const endpoint = 'https://us-central1-tcf-backend-prod.cloudfunctions.net/teams/public/<?php echo $subdomain.'/'.$cause_id; ?>?only_visible=true&only_parents=true';

        let allTeams = [];
		let currentIndex = 0;
		const batchSize = 9;
		
        const container = document.getElementById('team-cards');
        const loadMoreBtn = document.getElementById('load-more-teams-btn');
		fetchMore();
		function fetchMore(){
        fetch(endpoint)
            .then(res => res.json())
            .then(data => {
				console.log('data');
                allTeams = data;
				renderNextBatch();
            })
            .catch(err => {
                container.textContent = 'Failed to load teams.';
                console.error(err);
            });
		}
        function renderNextBatch() {
			const nextBatch = allTeams.slice(currentIndex, currentIndex + batchSize);

            nextBatch.forEach(team => {
                const name = team.team_name;
                const donations_total = team.effective_amount_raised_cents / 100;
				

				
                const card = document.createElement('div');
                card.className = 'team-card';
				card.dataset.id = team.id;
                const nameEl = document.createElement('div');
                nameEl.className = 'name';
                nameEl.textContent = name;

                const totalEl = document.createElement('div');
                totalEl.className = 'total';

				

				totalEl.textContent = "$"+donations_total;

				// Set tooltip with full date/time

                card.appendChild(nameEl);
                card.appendChild(totalEl);
                container.appendChild(card);
            });
			currentIndex += batchSize;

			if (currentIndex >= allTeams.length) {
				loadMoreBtn.style.display = 'none';
			}


        }

		
		loadMoreBtn.addEventListener('click', renderNextBatch);

    })();
    </script>
	
    <?php
} ?>
</div>
	<?php
    return ob_get_clean();
}