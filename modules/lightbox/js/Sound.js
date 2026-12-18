/*
Copyright (c) 2006, Gustavo Ribeiro Amigo
All rights reserved.

Redistribution and use in source and binary forms, with or without modification, are permitted provided that the following conditions are met:

    * Redistributions of source code must retain the above copyright notice, this list of conditions and the following disclaimer.
    * Redistributions in binary form must reproduce the above copyright notice, this list of conditions and the following disclaimer in the documentation and/or other materials provided with the distribution.
    * Neither the name of the author nor the names of its contributors may be used to endorse or promote products derived from this software without specific prior written permission.

THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE, DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.

*/

/* fix21: the original Sound.js embedded a hidden Flash movie (SoundBridge.swf) with
   http:// macromedia download links (active mixed content on https pages). Flash no longer
   works in modern browsers, and calls to the missing movie threw "proxyMethods is not a
   function", which stopped the lightbox close button. This is the same API implemented with
   HTML5 <audio>. Positions and durations are in milliseconds, volume is 0..100, as in Flash. */

    function Sound(options) {

        this.options = options;
        if(this.options == undefined) this.options = new Object();

        if(Sound.id_count == undefined) {
            Sound.id_count = 1;
        } else {
            Sound.id_count ++;
        }

        if(Sound.instances == undefined) {
            Sound.instances = new Object();
        }

        this.object_id = 'object_id_' + Sound.id_count;

        Sound.instances[this.object_id] = this;

        this.audio = document.createElement('audio');
        this.audio.id = this.object_id;
        this.audio.preload = 'auto';
        this.audio.style.display = 'none';
        this.volume = 100;
        this.loaded = false;
        this.url = null;
        var self = this;
        this.audio.addEventListener('ended', function () { self.onSoundComplete(); });
        if (document.body) {
            document.body.appendChild(this.audio);
        }
    }

    Sound.prototype.loadSound = function(url, streaming) {
        if (this.url != url) {
            this.url = url;
            this.audio.src = url;
            this.loaded = true;
        }
        return true;
    }

    Sound.prototype.start = function(secondOffset, loops){
        try {
            if (secondOffset) this.audio.currentTime = secondOffset;
        } catch (e) {}
        this.audio.loop = (loops && loops > 1) ? true : false;
        var pr = this.audio.play();
        if (pr && pr.catch) pr.catch(function () {});
    }

    Sound.prototype.stop = function() {
        this.audio.pause();
    }

    Sound.prototype.getId3 = function() {
        return '';
    }

    Sound.prototype.getPan = function() {
        return 0;
    }

    Sound.prototype.getTransform = function() {
        return null;
    }

    Sound.prototype.getVolume = function(){
        return this.volume;
    }

    Sound.prototype.setPan = function(value){
    }

    Sound.prototype.setTransform = function(transformObject){
    }

    Sound.prototype.setVolume = function(value){
        value = Number(value);
        if (isNaN(value)) return;
        if (value < 0) value = 0;
        if (value > 100) value = 100;
        this.volume = value;
        this.audio.volume = value / 100;
        this.audio.muted = (value == 0);
    }

    Sound.prototype.getDuration = function(){
        var d = this.audio.duration;
        return (d && isFinite(d)) ? d * 1000 : 0;
    }

    Sound.prototype.setDuration = function(value){
    }

    Sound.prototype.getPosition = function(){
        return (this.audio.currentTime || 0) * 1000;
    }

    Sound.prototype.setPosition = function(value){
        try { this.audio.currentTime = value / 1000; } catch (e) {}
    }

    Sound.prototype.getBytesLoaded = function(){
        return this.loaded ? 1 : 0;
    }

    Sound.prototype.getBytesTotal = function(){
        return 1;
    }

    Sound.prototype.onLoad = function(success){
    }

    Sound.prototype.onSoundComplete = function(){
    }

    Sound.trace = function(value, isJavascript) {
    }
