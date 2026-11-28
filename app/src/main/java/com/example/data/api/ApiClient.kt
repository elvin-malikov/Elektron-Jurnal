package com.example.data.api

import com.example.data.storage.SessionManager
import com.squareup.moshi.Moshi
import com.squareup.moshi.kotlin.reflect.KotlinJsonAdapterFactory
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.moshi.MoshiConverterFactory
import java.util.concurrent.TimeUnit

import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.ResponseBody.Companion.toResponseBody
import java.io.IOException

class ApiClient(private val sessionManager: SessionManager) {

    private val moshi: Moshi = Moshi.Builder()
        .add(KotlinJsonAdapterFactory())
        .build()

    // When LiteSpeed does not have pretty permalinks enabled, fallback to ?rest_route=/...
    @Volatile
    var useQueryParamRestRoute: Boolean = false

    private val authInterceptor = Interceptor { chain ->
        val original = chain.request()
        val requestBuilder = original.newBuilder()

        val token = sessionManager.authToken
        if (!token.isNullOrEmpty()) {
            requestBuilder.header("Authorization", "Bearer $token")
        }
        requestBuilder.header("Accept", "application/json")
        requestBuilder.header("Content-Type", "application/json")
        requestBuilder.header("X-Requested-With", "XMLHttpRequest")

        chain.proceed(requestBuilder.build())
    }

    // Automatically intercepts LiteSpeed 404/HTML responses and retries via ?rest_route=
    // Also prevents Moshi from choking on HTML error pages by throwing descriptive IOExceptions
    private val restRouteAndHtmlSanitizerInterceptor = Interceptor { chain ->
        val original = chain.request()
        val originalUrl = original.url.toString()

        val requestToExecute = if (useQueryParamRestRoute && originalUrl.contains("/wp-json/")) {
            val path = "/" + originalUrl.substringAfter("/wp-json/")
            val newUrl = original.url.newBuilder()
                .encodedPath("/")
                .removeAllQueryParameters("rest_route")
                .addQueryParameter("rest_route", path)
                .build()
            original.newBuilder().url(newUrl).build()
        } else {
            original
        }

        var response = chain.proceed(requestToExecute)

        fun checkIsHtml(resp: okhttp3.Response): Pair<Boolean, String> {
            val contentType = resp.body?.contentType()?.toString()?.lowercase() ?: ""
            val peek = try {
                resp.peekBody(2048).string().trim()
            } catch (_: Exception) {
                ""
            }
            val hasHtmlTag = peek.startsWith("<!DOCTYPE", ignoreCase = true) ||
                    peek.startsWith("<html", ignoreCase = true) ||
                    peek.startsWith("<head", ignoreCase = true) ||
                    peek.startsWith("<title", ignoreCase = true) ||
                    peek.startsWith("<?xml", ignoreCase = true) ||
                    peek.contains("<title>404", ignoreCase = true) ||
                    peek.contains("LiteSpeed Web Server", ignoreCase = true) ||
                    peek.contains("404 Not Found", ignoreCase = true)

            val isHtml = contentType.contains("text/html") || contentType.contains("application/xhtml+xml") || hasHtmlTag
            return Pair(isHtml, peek)
        }

        var (isHtml, peekContent) = checkIsHtml(response)

        // If 404 or HTML received on /wp-json/, attempt fallback to WordPress ?rest_route=
        if ((response.code == 404 || isHtml) && requestToExecute.url.toString().contains("/wp-json/")) {
            val path = "/" + requestToExecute.url.toString().substringAfter("/wp-json/")
            val fallbackUrl = requestToExecute.url.newBuilder()
                .encodedPath("/")
                .removeAllQueryParameters("rest_route")
                .addQueryParameter("rest_route", path)
                .build()

            response.close()

            val retryRequest = requestToExecute.newBuilder()
                .url(fallbackUrl)
                .build()

            response = chain.proceed(retryRequest)
            val retryCheck = checkIsHtml(response)
            isHtml = retryCheck.first
            peekContent = retryCheck.second
            if (!isHtml && response.code != 404) {
                useQueryParamRestRoute = true
            }
        }

        // If response is still HTML (even if HTTP 200 or 404), throw a user-friendly IOException
        if (isHtml) {
            val code = response.code
            val is404 = code == 404 || peekContent.contains("404 Not Found", ignoreCase = true) || peekContent.contains("<title>404", ignoreCase = true)
            val is500 = code == 500 || peekContent.contains("500 Internal Server", ignoreCase = true)
            val isLiteSpeed = peekContent.contains("LiteSpeed", ignoreCase = true)

            response.close()

            if (is404) {
                val serverName = if (isLiteSpeed) "LiteSpeed Web Server" else "WordPress"
                throw IOException(
                    "WordPress REST API marşrutu tapılmadı ($serverName 404 Not Found).\n\n" +
                    "Zəhmət olmasa yoxlayın:\n" +
                    "1. 'elektron-jurnal-mobile-api' plugini WordPress saytınızda aktivləşdirilibmi?\n" +
                    "2. WordPress Paneli -> Ayarlar -> Daimi Keçidlər (Permalinks) bölməsindən 'Yazı adı' (Post name) seçib 'Yadda saxla' basın.\n" +
                    "3. Sayt ünvanında artıq '/wp-json' yazmayın (Məsələn: https://mekteb.edu.az)."
                )
            } else if (is500) {
                throw IOException(
                    "WordPress serverində daxili xəta baş verdi (HTTP 500 Internal Server Error).\n" +
                    "WordPress xəta loqlarını (error.log) və aktiv plaginləri yoxlayın."
                )
            } else {
                throw IOException(
                    "Server REST API əvəzinə HTML veb səhifəsi qaytardı (HTTP $code).\n" +
                    "Zəhmət olmasa sayt ünvanının düzgünlüyünü və WordPress plagininin aktivliyini yoxlayın."
                )
            }
        }

        // Sanitize response: if WordPress printed PHP notices/warnings or UTF-8 BOM before JSON
        val body = response.body
        if (body != null) {
            val rawPeek = try {
                response.peekBody(4096).string()
            } catch (_: Exception) { "" }

            val jsonStartIndex = rawPeek.indexOfFirst { it == '{' || it == '[' }
            if (jsonStartIndex > 0) {
                val fullBody = body.string()
                val actualIndex = fullBody.indexOfFirst { it == '{' || it == '[' }
                if (actualIndex > 0) {
                    val cleanJson = fullBody.substring(actualIndex)
                    val newBody = cleanJson.toResponseBody("application/json; charset=utf-8".toMediaTypeOrNull())
                    return@Interceptor response.newBuilder().body(newBody).build()
                }
            }
        }

        response
    }

    private val loggingInterceptor = HttpLoggingInterceptor().apply {
        level = HttpLoggingInterceptor.Level.BODY
    }

    val okHttpClient: OkHttpClient = OkHttpClient.Builder()
        .addInterceptor(authInterceptor)
        .addInterceptor(restRouteAndHtmlSanitizerInterceptor)
        .addInterceptor(loggingInterceptor)
        .connectTimeout(15, TimeUnit.SECONDS)
        .readTimeout(15, TimeUnit.SECONDS)
        .writeTimeout(15, TimeUnit.SECONDS)
        .build()

    companion object {
        fun sanitizeBaseUrl(input: String): String {
            var url = input.trim()
            if (!url.startsWith("http://") && !url.startsWith("https://")) {
                url = "https://$url"
            }
            url = url.trimEnd('/')

            // Strip trailing wp-json if user manually typed it
            if (url.endsWith("/wp-json", ignoreCase = true)) {
                url = url.substring(0, url.length - 8).trimEnd('/')
            }

            return "$url/"
        }
    }

    fun getService(): ApiService {
        val base = sanitizeBaseUrl(sessionManager.serverUrl)

        return Retrofit.Builder()
            .baseUrl(base)
            .client(okHttpClient)
            .addConverterFactory(MoshiConverterFactory.create(moshi).asLenient())
            .build()
            .create(ApiService::class.java)
    }

    /**
     * Test connection to the configured WordPress site.
     * Tries both /wp-json/ and fallback ?rest_route= automatically.
     */
    suspend fun testServerConnection(): Result<String> = withContext(Dispatchers.IO) {
        val base = sanitizeBaseUrl(sessionManager.serverUrl)
        try {
            // First attempt: Pretty permalinks (/wp-json/)
            val checkReq = Request.Builder()
                .url("${base}wp-json/elektron-jurnal/v1/auth/me")
                .header("Accept", "application/json")
                .get()
                .build()

            val response = okHttpClient.newCall(checkReq).execute()
            val code = response.code
            response.close()

            if (code == 200 || code == 401) {
                useQueryParamRestRoute = false
                return@withContext Result.success("Serverlə əlaqə quruldu (/wp-json/ rejimi aktivdir). 'elektron-jurnal-mobile-api' işləkdir!")
            }

            // Second attempt: Native WordPress query param fallback (?rest_route=)
            val fallbackReq = Request.Builder()
                .url("${base}?rest_route=/elektron-jurnal/v1/auth/me")
                .header("Accept", "application/json")
                .get()
                .build()

            val fallbackResponse = okHttpClient.newCall(fallbackReq).execute()
            val fallbackCode = fallbackResponse.code
            fallbackResponse.close()

            if (fallbackCode == 200 || fallbackCode == 401) {
                useQueryParamRestRoute = true
                return@withContext Result.success("Serverlə əlaqə uğurla quruldu (LiteSpeed üçün avtomatik ?rest_route= rejimi aktiv edildi)!")
            }

            if (code == 404 && fallbackCode == 404) {
                return@withContext Result.failure(Exception(
                    "LiteSpeed 404 xətası: WordPress saytınızda 'elektron-jurnal-mobile-api' plugini tapılmadı.\n" +
                    "Zəhmət olmasa WordPress İdarəetmə Paneli -> Pluginlər bölməsindən plugini aktivləşdirin."
                ))
            }

            Result.failure(Exception("Server cavab kodu: HTTP $code (Fallback: $fallbackCode)"))
        } catch (e: Exception) {
            Result.failure(Exception("Serverə qoşulmaq mümkün olmadı: ${e.localizedMessage ?: e.message}"))
        }
    }
}
