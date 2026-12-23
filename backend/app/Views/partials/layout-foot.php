  </main>
</div>
<div class="wf-toast-wrap" id="wfToastWrap"></div>
<script>
(function () {
  var messages = {
    lead_created: ['success', 'নতুন অর্ডার/লিড যোগ হয়েছে।'],
    lead_updated: ['success', 'লিড আপডেট হয়েছে।'],
    lead_deleted: ['success', 'লিড ডিলিট হয়েছে।'],
    lead_converted: ['success', 'লিড সফলভাবে কাস্টমারে রূপান্তরিত হয়েছে।'],
    task_created: ['success', 'নতুন কাজ যুক্ত হয়েছে।'],
    task_updated: ['success', 'কাজ আপডেট হয়েছে।'],
    task_deleted: ['success', 'কাজ ডিলিট হয়েছে।'],
    team_member_added: ['success', 'টিম মেম্বার যোগ হয়েছে।'],
    team_role_updated: ['success', 'রোল আপডেট হয়েছে।'],
    team_member_removed: ['success', 'টিম মেম্বার সরানো হয়েছে।'],
    settings_profile_updated: ['success', 'বিজনেস প্রোফাইল আপডেট হয়েছে।'],
    settings_modules_updated: ['success', 'মডিউল সেটিংস আপডেট হয়েছে।']
  };
  var params = new URLSearchParams(window.location.search);
  var code = params.get('msg');
  if (code && messages[code]) {
    var wrap = document.getElementById('wfToastWrap');
    var toast = document.createElement('div');
    toast.className = 'wf-toast ' + messages[code][0];
    toast.textContent = messages[code][1];
    wrap.appendChild(toast);
    setTimeout(function () { toast.remove(); }, 4000);
    params.delete('msg');
    var qs = params.toString();
    var newUrl = window.location.pathname + (qs ? '?' + qs : '') + window.location.hash;
    window.history.replaceState({}, '', newUrl);
  }
})();
</script>
</body>
</html>
