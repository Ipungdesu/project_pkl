(function (global) {
    'use strict';

    var profileSaveQueue = Promise.resolve(true);
    var profileSaveFailed = false;
    ['session', 'profiles', 'applications', 'issuedDocuments', 'flash'].forEach(function (key) {
        try {
            global.localStorage.removeItem('ewf_karir_' + key);
        } catch (error) {
            console.warn('Legacy career data could not be cleared from this browser.', error);
        }
    });

    function currentUser() {
        return global.EWF_CAREER_AUTH_USER || null;
    }

    function saveCareerProfile(profile) {
        var urls = global.EWF_CAREER_URLS || {};
        var token = global.document.querySelector('meta[name="csrf-token"]');
        var payload = Object.assign({}, profile);
        delete payload.avatar;
        delete payload.documents;
        delete payload.documentsComplete;
        delete payload.nikPersisted;
        delete payload.phonePersisted;
        delete payload.maskedNik;
        delete payload.maskedPhone;
        if (!urls.profileSave || !token) {
            profileSaveFailed = true;
            global.dispatchEvent(new CustomEvent('ewf:career-profile-save-error', {
                detail: { message: 'Profil tidak dapat disimpan ke server. Muat ulang halaman dan coba kembali.' }
            }));
            return;
        }

        profileSaveQueue = profileSaveQueue.then(function () {
            return global.fetch(urls.profileSave, {
                method: 'PUT',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token.content
                },
                body: JSON.stringify({ profile: payload })
            }).then(function (response) {
                var contentType = response.headers.get('content-type') || '';
                if (response.redirected || contentType.indexOf('application/json') === -1) {
                    throw new Error('Sesi login berakhir atau server mengembalikan respons yang tidak dikenal. Masuk kembali dan coba lagi.');
                }

                return response.json().catch(function () {
                    return {};
                }).then(function (payload) {
                    if (!response.ok) {
                        var errors = payload.errors || {};
                        var errorKeys = Object.keys(errors);
                        var firstError = errorKeys.length ? errors[errorKeys[0]][0] : null;
                        throw new Error(firstError || payload.message || 'Profil gagal disimpan.');
                    }

                    profileSaveFailed = false;
                    return true;
                });
            });
        }).catch(function (error) {
            profileSaveFailed = true;
            console.error('Career profile persistence failed.', error);
            global.dispatchEvent(new CustomEvent('ewf:career-profile-save-error', {
                detail: { message: error.message || 'Profil gagal disimpan ke server.' }
            }));
            return false;
        });
    }

    var EwfCareerMock = {
        profile: {
            get: function (email) {
                var user = currentUser();
                if (!user || (email && String(email).trim().toLowerCase() !== String(user.email || '').toLowerCase())) {
                    return {};
                }

                return global.EWF_CAREER_PROFILE || {};
            },

            saveDraft: function (data, email) {
                var user = currentUser();
                if (!user || (email && String(email).trim().toLowerCase() !== String(user.email || '').toLowerCase())) {
                    return null;
                }

                var profile = Object.assign({}, global.EWF_CAREER_PROFILE || {}, data || {});
                global.EWF_CAREER_PROFILE = profile;
                saveCareerProfile(profile);

                return profile;
            },

            complete: function (data, email) {
                return EwfCareerMock.profile.saveDraft(
                    Object.assign({}, data || {}, { selesai: true }),
                    email
                );
            },

            flush: function () {
                return profileSaveQueue.then(function (saved) {
                    return saved && !profileSaveFailed;
                });
            },

            hasBasicProfile: function (email) {
                var profile = EwfCareerMock.profile.get(email);

                return profile.profileComplete === true
                    || (profile.selesai === true && profile.nikPersisted === true);
            },

            isComplete: function (email) {
                var profile = EwfCareerMock.profile.get(email);

                if (profile.profileComplete === true && profile.documentsComplete === true) {
                    return true;
                }

                return profile.selesai === true
                    && profile.nikPersisted === true
                    && profile.documentsComplete === true;
            }
        }
    };

    global.EwfCareerMock = EwfCareerMock;
})(window);
