package com.timotheia;

import java.math.BigDecimal;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

/**
 * Offline checks, no network and no test framework: run the main method,
 * it exits non-zero on the first failed assertion.
 *
 *   javac -d out $(find src -name '*.java')
 *   java -cp out com.timotheia.OfflineTest
 */
public final class OfflineTest {

    private static int checks = 0;

    private OfflineTest() {
    }

    public static void main(String[] args) {
        // JSON: nested values, precision, escapes, round-trip.
        Map<String, Object> parsed = Json.parseObject(
                "{\"id\":\"abc\",\"amount\":\"25\",\"fee\":0,\"nested\":{\"ok\":true},"
                        + "\"list\":[1,2.50,null],\"text\":\"a\\\"b\\n\\u00e9\"}");
        check("abc".equals(parsed.get("id")), "string field");
        check(new BigDecimal("0").equals(parsed.get("fee")), "zero stays exact");
        check(Boolean.TRUE.equals(((Map<?, ?>) parsed.get("nested")).get("ok")), "nested boolean");
        List<?> list = (List<?>) parsed.get("list");
        check(list.size() == 3 && list.get(2) == null, "array with null");
        check(new BigDecimal("2.50").equals(list.get(1)), "decimal scale preserved");
        check("a\"b\n\u00e9".equals(parsed.get("text")), "escapes decoded");
        Map<String, Object> roundTrip = Json.parseObject(Json.stringify(parsed));
        check(roundTrip.get("text").equals(parsed.get("text")), "stringify round-trip");

        // JSON: malformed input is rejected, not silently repaired.
        check(throwsIllegalArgument(new Runnable() {
            public void run() {
                Json.parse("{\"a\":}");
            }
        }), "malformed object rejected");
        check(throwsIllegalArgument(new Runnable() {
            public void run() {
                Json.parse("[1,2] trailing");
            }
        }), "trailing characters rejected");

        // Units rule: whole-units strings only.
        check("25".equals(TimotheiaClient.validateWholeUnits("25")), "whole amount ok");
        check("0.01".equals(TimotheiaClient.validateWholeUnits("0.01")), "fractional amount ok");
        check(throwsIllegalArgument(new Runnable() {
            public void run() {
                TimotheiaClient.validateWholeUnits("1e6");
            }
        }), "exponent amount rejected");
        check(throwsIllegalArgument(new Runnable() {
            public void run() {
                TimotheiaClient.validateWholeUnits("-5");
            }
        }), "negative amount rejected");
        check(throwsIllegalArgument(new Runnable() {
            public void run() {
                TimotheiaClient.validateWholeUnits("");
            }
        }), "empty amount rejected");

        // Address shape.
        check(TimotheiaClient.isEvmAddress("0x09B8a527BB6a9F1bee5f5334ACD849011e9067BF"), "evm address ok");
        check(!TimotheiaClient.isEvmAddress("0x1234"), "short address rejected");

        // Query encoding: spaces and reserved characters cannot break out.
        Map<String, String> q = new LinkedHashMap<String, String>();
        q.put("need", "pay 0xB 5 USDC, 0xC confirms");
        q.put("chain", "base");
        String qs = TimotheiaClient.queryString(q);
        check(qs.startsWith("?need=pay%200xB%205%20USDC%2C%200xC%20confirms&chain=base"),
                "query encoded: " + qs);

        // Error shape: {error:{code,message,retryable}} and {error:"text"}.
        TimotheiaClient.ApiException e1 = TimotheiaClient.ApiException.from(422,
                Json.parse("{\"error\":{\"code\":\"template_not_supported\","
                        + "\"message\":\"not on solana\",\"retryable\":false}}"), "raw");
        check(e1.status == 422 && "template_not_supported".equals(e1.code) && !e1.retryable,
                "structured error parsed");
        TimotheiaClient.ApiException e2 = TimotheiaClient.ApiException.from(409,
                Json.parse("{\"error\":\"in_progress\"}"), "raw");
        check("in_progress".equals(e2.code), "string error parsed");

        System.out.println("OfflineTest: " + checks + " checks passed");
    }

    private static void check(boolean condition, String label) {
        checks++;
        if (!condition) {
            throw new AssertionError("FAILED: " + label);
        }
    }

    private static boolean throwsIllegalArgument(Runnable r) {
        try {
            r.run();
            return false;
        } catch (IllegalArgumentException expected) {
            return true;
        }
    }
}
