(function(){
    var SKIP={password:1,hidden:1,checkbox:1,radio:1,file:1,button:1,submit:1,reset:1,image:1,range:1,color:1,date:1,'datetime-local':1,month:1,week:1,time:1,number:1};
    var PRINT_CSS='html,body,body *,body *::placeholder{text-transform:uppercase!important}';

    function canUpper(el){
        if(!el||el.disabled||el.hasAttribute('data-keep-password'))return false;
        var tag=el.tagName;
        if(tag==='TEXTAREA')return !el.hasAttribute('data-keep-password');
        if(tag!=='INPUT')return false;
        var type=String(el.getAttribute('type')||el.type||'text').toLowerCase();
        return !SKIP[type];
    }

    function upperField(el){
        if(!canUpper(el))return;
        var next=String(el.value||'').toLocaleUpperCase('fr-FR');
        if(next===el.value)return;
        var start=null,end=null;
        try{start=el.selectionStart;end=el.selectionEnd;}catch(e){}
        el.value=next;
        if(start!=null&&end!=null){
            try{el.setSelectionRange(start,end);}catch(e){}
        }
    }

    function upperOptions(root){
        (root||document).querySelectorAll('option').forEach(function(opt){
            if(!opt.hasAttribute('value')) opt.setAttribute('value', opt.value);
            var next=String(opt.textContent||'').toLocaleUpperCase('fr-FR');
            if(next!==opt.textContent) opt.textContent=next;
        });
    }

    function styleDoc(doc){
        try{
            if(!doc||!doc.documentElement)return;
            if(doc.getElementById('ajUpperPrint'))return;
            var style=doc.createElement('style');
            style.id='ajUpperPrint';
            style.textContent=PRINT_CSS;
            (doc.head||doc.documentElement).appendChild(style);
        }catch(e){}
    }

    function styleFrames(){
        document.querySelectorAll('iframe').forEach(function(frame){
            try{styleDoc(frame.contentDocument);}catch(e){}
        });
    }

    function armWindow(win){
        if(!win)return win;
        var n=0;
        (function tick(){
            try{styleDoc(win.document);}catch(e){}
            if(++n<40)setTimeout(tick,50);
        })();
        return win;
    }

    document.addEventListener('input',function(e){upperField(e.target);},true);
    document.addEventListener('change',function(e){upperField(e.target);},true);
    document.addEventListener('blur',function(e){upperField(e.target);},true);
    upperOptions(document);

    if(window.open){
        var nativeOpen=window.open;
        window.open=function(){
            return armWindow(nativeOpen.apply(window,arguments));
        };
    }

    var obs=new MutationObserver(function(){ styleFrames(); upperOptions(document); });
    if(document.documentElement){
        obs.observe(document.documentElement,{childList:true,subtree:true});
    }
    document.addEventListener('DOMContentLoaded',styleFrames);
})();
